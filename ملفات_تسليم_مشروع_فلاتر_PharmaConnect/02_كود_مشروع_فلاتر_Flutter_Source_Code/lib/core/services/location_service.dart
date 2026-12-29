import 'dart:convert';
import 'dart:math';
import 'package:flutter/widgets.dart';
import 'package:geolocator_platform_interface/geolocator_platform_interface.dart';
import 'package:http/http.dart' as http;

/// مصدر موقع المريض الحالي، من الأدق إلى المجهول
enum LocationSource { gps, manual, network, unknown }

/// خدمة إدارة الموقع الجغرافي الفعلي للعميل وحساب المسافات الحقيقية
class LocationService extends ChangeNotifier {
  static final LocationService _instance = LocationService._internal();
  factory LocationService() => _instance;
  LocationService._internal();

  // مركز افتراضي لعرض الخريطة فقط، ولا يُستخدم لحساب المسافة ما دام الموقع غير معروف
  double _userLat = 15.3350;
  double _userLng = 44.1950;
  LocationSource _source = LocationSource.unknown;
  String _locationName = 'الموقع غير محدد';
  bool _isLocating = false;

  double get userLat => _userLat;
  double get userLng => _userLng;
  LocationSource get source => _source;
  bool get hasLocation => _source != LocationSource.unknown;
  String get locationName => _locationName;
  bool get isLocating => _isLocating;

  void _safeNotify() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (hasListeners) {
        notifyListeners();
      }
    });
  }

  /// تحديد موقع المريض: GPS أولاً (REQ-SRCH-02)، ثم موقع تقريبي من عنوان الشبكة.
  /// المدينة التي اختارها المستخدم يدوياً لا تُستبدل إلا عند تمرير [overrideManual].
  Future<void> fetchCurrentLocation({bool overrideManual = false}) async {
    if (_isLocating || (_source == LocationSource.manual && !overrideManual)) return;
    _isLocating = true;
    _safeNotify();

    try {
      if (!await _locateByGps() && _source != LocationSource.gps) {
        await _locateByNetwork();
      }
    } finally {
      _isLocating = false;
      _safeNotify();
    }
  }

  Future<bool> _locateByGps() async {
    try {
      final geolocator = GeolocatorPlatform.instance;
      if (!await geolocator.isLocationServiceEnabled()) return false;

      var permission = await geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await geolocator.requestPermission();
      }
      if (permission != LocationPermission.always && permission != LocationPermission.whileInUse) {
        return false;
      }

      final position = await geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 10),
        ),
      );
      _set(position.latitude, position.longitude, LocationSource.gps, 'موقعي الحالي (GPS)');
      return true;
    } catch (_) {
      // الجهاز لا يدعم GPS (مثل نسخة سطح المكتب) أو انتهت مهلة التحديد
      return false;
    }
  }

  Future<void> _locateByNetwork() async {
    try {
      final response = await http
          .get(Uri.parse('https://ipapi.co/json/'))
          .timeout(const Duration(seconds: 4));
      if (response.statusCode != 200) return;

      final data = json.decode(utf8.decode(response.bodyBytes));
      if (data['latitude'] is num && data['longitude'] is num) {
        _set(
          (data['latitude'] as num).toDouble(),
          (data['longitude'] as num).toDouble(),
          LocationSource.network,
          'موقع تقريبي (${data['city'] ?? 'حسب الشبكة'})',
        );
      }
    } catch (_) {
      // يبقى الموقع غير محدد، ولا نفترض موقعاً لا نعرفه
    }
  }

  void _set(double lat, double lng, LocationSource source, String name) {
    _userLat = lat;
    _userLng = lng;
    _source = source;
    _locationName = name;
  }

  /// تعيين موقع العميل يدوياً (مثلاً عند اختيار مدينة من القائمة)
  void setManualLocation(double lat, double lng, String cityName) {
    _set(lat, lng, LocationSource.manual, cityName);
    notifyListeners();
  }

  /// المسافة من موقع العميل بالكيلومتر، أو null إذا كان موقعه غير معروف
  double? distanceTo(double destLat, double destLng) =>
      hasLocation ? distanceBetween(_userLat, _userLng, destLat, destLng) : null;

  /// حساب المسافة بصيغة Haversine بين نقطتين (بالكيلومتر)
  static double distanceBetween(double lat1, double lng1, double lat2, double lng2) {
    const double earthRadiusKm = 6371.0;

    final double dLat = _degreesToRadians(lat2 - lat1);
    final double dLng = _degreesToRadians(lng2 - lng1);

    final double a = sin(dLat / 2) * sin(dLat / 2) +
        cos(_degreesToRadians(lat1)) *
            cos(_degreesToRadians(lat2)) *
            sin(dLng / 2) *
            sin(dLng / 2);

    final double c = 2 * atan2(sqrt(a), sqrt(1 - a));

    return (earthRadiusKm * c * 10).roundToDouble() / 10; // تقريب لأقرب 100 متر
  }

  static double _degreesToRadians(double degrees) {
    return degrees * (pi / 180.0);
  }
}
