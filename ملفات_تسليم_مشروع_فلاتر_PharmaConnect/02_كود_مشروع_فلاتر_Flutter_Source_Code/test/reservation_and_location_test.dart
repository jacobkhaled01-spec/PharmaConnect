import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator_platform_interface/geolocator_platform_interface.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:pharma_connect_client/core/errors/app_exceptions.dart';
import 'package:pharma_connect_client/core/network/api_service.dart';
import 'package:pharma_connect_client/core/services/location_service.dart';
import 'package:pharma_connect_client/data/models/medicine_search_model.dart';
import 'package:pharma_connect_client/presentation/screens/medicine_details_screen.dart';
import 'package:pharma_connect_client/presentation/screens/reservation_pass_screen.dart';

Map<String, dynamic> pharmacyJson = {
  'id': 1,
  'name': 'صيدلية الشفاء',
  'phone': '777',
  'address': 'حدة',
  'latitude': 15.3268,
  'longitude': 44.1951,
};

Map<String, dynamic> reservationJson({String status = 'pending'}) => {
      'id': 7,
      'reservation_code': 'RES-ABC123',
      'status': status,
      'total_amount': 2400,
      'expires_at': DateTime.now().add(const Duration(minutes: 30)).toUtc().toIso8601String(),
      'ttl_seconds_remaining': 1800,
      'is_expired': false,
      'pharmacy': pharmacyJson,
      'items': [
        {'medicine_name': 'Panadol', 'scientific_name': 'Paracetamol', 'quantity': 2, 'unit_price': 1200, 'subtotal': 2400},
      ],
      'created_at': DateTime.now().toUtc().toIso8601String(),
    };

Map<String, dynamic> stockJson = {
  'stock_id': 5,
  'medicine': {'id': 1, 'trade_name': 'Panadol', 'scientific_name': 'Paracetamol'},
  'pharmacy': pharmacyJson,
  'available_quantity': 9,
  'price': 1200,
  'currency': 'YER',
  'status': 'available',
  'distance_km': null,
};

http.Response jsonResponse(Object body, [int status = 200]) =>
    http.Response.bytes(utf8.encode(json.encode(body)), status, headers: {'content-type': 'application/json'});

class FakeGps extends GeolocatorPlatform {
  FakeGps(this.permission);
  final LocationPermission permission;

  @override
  Future<bool> isLocationServiceEnabled() async => true;
  @override
  Future<LocationPermission> checkPermission() async => permission;
  @override
  Future<LocationPermission> requestPermission() async => permission;
  @override
  Future<Position> getCurrentPosition({LocationSettings? locationSettings}) async => Position(
        latitude: 15.36,
        longitude: 44.18,
        timestamp: DateTime.now(),
        accuracy: 5,
        altitude: 0,
        altitudeAccuracy: 0,
        heading: 0,
        headingAccuracy: 0,
        speed: 0,
        speedAccuracy: 0,
      );
}

void main() {
  final api = ApiService();

  Future<T> withServer<T>(Future<T> Function() body, MockClientHandler handler) =>
      http.runWithClient(body, () => MockClient(handler));

  // تسجيل الخروج يفرغ الحجوزات المحفوظة بين الاختبارات
  setUp(() async {
    GeolocatorPlatform.instance = FakeGps(LocationPermission.deniedForever);
    await withServer(api.logout, (_) async => jsonResponse({}));
  });

  group('الحجز', () {
    test('الدواء قليل الكمية قابل للحجز، والنافد غير قابل', () {
      final item = MedicineSearchItem.fromJson(stockJson);
      expect(item.copyWith(status: 'low_stock', availableQuantity: 3).isReservable, isTrue);
      expect(item.copyWith(status: 'out_of_stock').isReservable, isFalse);
      expect(item.copyWith(availableQuantity: 0).isReservable, isFalse);
    });

    test('رفض الخادم يظهر سببه ولا ينتج حجزاً وهمياً', () async {
      await withServer(() async {
        await expectLater(
          api.createReservation(stockId: 5, pharmacyId: 1, quantity: 2),
          throwsA(isA<ValidationException>().having((e) => e.message, 'message', 'الكمية غير كافية')),
        );
      }, (_) async => jsonResponse({'success': false, 'message': 'الكمية غير كافية'}, 422));
      expect(api.cachedReservations, isEmpty);
    });

    test('انقطاع الاتصال وخطأ الخادم لا ينتجان حجزاً وهمياً', () async {
      for (final handler in <MockClientHandler>[
        (_) async => throw http.ClientException('offline'),
        (_) async => jsonResponse({'message': 'Server Error'}, 500),
      ]) {
        await withServer(() async {
          await expectLater(
            api.createReservation(stockId: 5, pharmacyId: 1),
            throwsA(isA<NetworkException>()),
          );
        }, handler);
        expect(api.cachedReservations, isEmpty);
      }
    });

    test('حجز سُجل في الخادم وضاع رده يُسترجع للمستخدم المسجل', () async {
      await withServer(() async {
        await api.login('a@b.c', 'x');
        final result = await api.createReservation(stockId: 5, pharmacyId: 1, quantity: 2);
        expect(result.reservationCode, 'RES-ABC123');
        // حجز معروف مسبقاً لا يُعد نجاحاً للطلب الثاني
        await expectLater(
          api.createReservation(stockId: 5, pharmacyId: 1, quantity: 2),
          throwsA(isA<NetworkException>()),
        );
      }, (request) async {
        if (request.url.path.endsWith('/auth/login')) {
          return jsonResponse({
            'data': {
              'token': 't',
              'user': {'id': 1, 'name': 'م', 'email': 'a@b.c', 'role': 'patient'},
            },
          });
        }
        if (request.method == 'POST') throw http.ClientException('connection lost');
        return jsonResponse({
          'data': [reservationJson()],
        });
      });
    });

    test('الإلغاء يرسل رمز الحجز ويحدث الحالة', () async {
      late http.Request cancelRequest;
      await withServer(() async {
        final created = await api.createReservation(stockId: 5, pharmacyId: 1, quantity: 2);
        expect(api.activeReservationsCount, 1);
        final cancelled = await api.cancelReservation(created);
        expect(cancelled.status, 'cancelled');
        expect(api.activeReservationsCount, 0);
      }, (request) async {
        if (request.url.path.endsWith('/cancel')) {
          cancelRequest = request;
          return jsonResponse({'data': reservationJson(status: 'cancelled')});
        }
        return jsonResponse({'data': reservationJson()}, 201);
      });
      expect(cancelRequest.url.path, endsWith('/reservations/7/cancel'));
      expect(json.decode(cancelRequest.body), {'reservation_code': 'RES-ABC123'});
    });

    testWidgets('شاشة الدواء تبقى مفتوحة وتعرض سبب الرفض', (tester) async {
      await http.runWithClient(() async {
        await tester.pumpWidget(MaterialApp(
          home: MedicineDetailsScreen(item: MedicineSearchItem.fromJson(stockJson)),
        ));
        final button = find.textContaining('حجز مؤكد الآن');
        await tester.ensureVisible(button);
        await tester.tap(button);
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 500));
        expect(find.text('الكمية غير كافية'), findsOneWidget);
        expect(find.byType(ReservationPassScreen), findsNothing);
      }, () => MockClient((request) async => request.method == 'POST'
          ? jsonResponse({'message': 'الكمية غير كافية'}, 422)
          : jsonResponse({}, 500)));
    });

    testWidgets('زر الإلغاء في التذكرة يطلب التأكيد ثم يلغي', (tester) async {
      var cancelCalls = 0;
      await http.runWithClient(() async {
        final created = await tester.runAsync(
          () => api.createReservation(stockId: 5, pharmacyId: 1, quantity: 2),
        );
        await tester.pumpWidget(MaterialApp(home: ReservationPassScreen(reservation: created!)));
        await tester.pump();

        final button = find.text('إلغاء الحجز');
        await tester.ensureVisible(button);
        await tester.tap(button);
        await tester.pumpAndSettle();
        await tester.tap(find.text('الاحتفاظ بالحجز'));
        await tester.pumpAndSettle();
        expect(cancelCalls, 0);

        await tester.tap(button);
        await tester.pumpAndSettle();
        await tester.tap(find.text('نعم، ألغِ الحجز'));
        await tester.pumpAndSettle();
        expect(cancelCalls, 1);
        expect(find.text('إلغاء الحجز'), findsNothing);
        expect(find.text('الحجز ملغي وتم فك حجز المخزون'), findsOneWidget);
        await tester.pumpWidget(const SizedBox());
      }, () => MockClient((request) async {
            if (request.url.path.endsWith('/cancel')) {
              cancelCalls++;
              return jsonResponse({'data': reservationJson(status: 'cancelled')});
            }
            if (request.url.host == 'ipapi.co') return jsonResponse({}, 500);
            return jsonResponse(
              {'data': reservationJson(status: cancelCalls > 0 ? 'cancelled' : 'pending')},
              request.method == 'POST' ? 201 : 200,
            );
          }));
    });
  });

  group('البحث والموقع', () {
    test('يرسل البحث موقع المريض', () async {
      late Uri uri;
      await withServer(() => api.searchMedicines(query: 'Pan', latitude: 15.36, longitude: 44.18), (request) async {
        uri = request.url;
        return jsonResponse({
          'data': [stockJson],
        });
      });
      expect(uri.queryParameters, containsPair('lat', '15.36'));
      expect(uri.queryParameters, containsPair('lng', '44.18'));
      expect(api.isShowingSampleData, isFalse);
    });

    test('خارج النطاق تُعرض الصيدليات الأبعد بمسافتها الحقيقية', () async {
      final items = await withServer(
        () => api.searchMedicines(latitude: 13.9667, longitude: 44.1833), // إب
        (request) async => jsonResponse({
          'data': request.url.queryParameters.containsKey('lat') ? [] : [stockJson],
        }),
      );
      expect(items.single.distanceKm, inInclusiveRange(145, 160));
    });

    test('عند انقطاع الاتصال تُعلَّم النتائج بأنها تجريبية', () async {
      final items = await withServer(api.searchMedicines, (_) async => throw http.ClientException('offline'));
      expect(items, isNotEmpty);
      expect(api.isShowingSampleData, isTrue);
    });

    test('تحديث الحساب لا يدّعي النجاح عند رفض الخادم', () async {
      final result = await withServer(() async {
        await api.login('a@b.c', 'x');
        return api.updateProfile(name: 'جديد', phone: '1');
      }, (request) async => request.method == 'PUT'
          ? jsonResponse({
              'errors': {
                'phone': ['رقم الهاتف هذا مسجل مسبقاً لحساب آخر.'],
              },
            }, 422)
          : jsonResponse({
              'data': {
                'token': 't',
                'user': {'id': 1, 'name': 'قديم', 'email': 'a@b.c', 'role': 'patient'},
              },
            }));
      expect(result.success, isFalse);
      expect(result.errorMessage, contains('مسجل مسبقاً'));
      expect(api.currentUser!.name, 'قديم');
    });

    testWidgets('GPS ثم الشبكة ثم موقع مجهول، والمدينة المختارة لا تُستبدل', (tester) async {
      final location = LocationService();
      expect(location.hasLocation, isFalse);
      expect(location.distanceTo(15.3268, 44.1951), isNull);

      await withServer(location.fetchCurrentLocation, (_) async => jsonResponse({}, 500));
      expect(location.source, LocationSource.unknown);

      await withServer(location.fetchCurrentLocation,
          (_) async => jsonResponse({'latitude': 15.3, 'longitude': 44.2, 'city': 'Sanaa'}));
      expect(location.source, LocationSource.network);

      GeolocatorPlatform.instance = FakeGps(LocationPermission.whileInUse);
      await location.fetchCurrentLocation();
      expect(location.source, LocationSource.gps);
      expect(location.userLat, 15.36);

      location.setManualLocation(13.9667, 44.1833, 'إب، اليمن');
      await location.fetchCurrentLocation();
      expect(location.source, LocationSource.manual);
      await location.fetchCurrentLocation(overrideManual: true);
      expect(location.source, LocationSource.gps);
    });
  });
}
