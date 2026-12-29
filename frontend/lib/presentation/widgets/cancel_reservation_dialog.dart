import 'package:flutter/material.dart';
import '../../core/errors/app_exceptions.dart';
import '../../core/network/api_service.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/reservation_model.dart';

/// طلب تأكيد المريض ثم إلغاء الحجز في الخادم وعرض النتيجة.
/// يعيد الحجز بحالته الجديدة، أو null إذا تراجع المريض أو تعذر الإلغاء.
Future<ReservationModel?> confirmAndCancelReservation(
  BuildContext context,
  ReservationModel reservation,
) async {
  final messenger = ScaffoldMessenger.of(context);

  final confirmed = await showDialog<bool>(
    context: context,
    builder: (dialogContext) => AlertDialog(
      title: const Text('إلغاء الحجز؟'),
      content: Text(
        'سيُلغى الحجز ${reservation.reservationCode} لدى ${reservation.pharmacy.name} '
        'ويصبح الدواء متاحاً لغيرك. لا يمكن التراجع عن الإلغاء.',
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(dialogContext, false),
          child: const Text('الاحتفاظ بالحجز'),
        ),
        TextButton(
          style: TextButton.styleFrom(foregroundColor: PharmaTheme.statusDanger),
          onPressed: () => Navigator.pop(dialogContext, true),
          child: const Text('نعم، ألغِ الحجز'),
        ),
      ],
    ),
  );
  if (confirmed != true) return null;

  try {
    final cancelled = await ApiService().cancelReservation(reservation);
    messenger.showSnackBar(
      const SnackBar(
        content: Text('تم إلغاء الحجز وإعادة الكمية إلى الصيدلية.'),
        backgroundColor: PharmaTheme.primaryGreenDark,
        behavior: SnackBarBehavior.floating,
      ),
    );
    return cancelled;
  } on AppException catch (e) {
    messenger.showSnackBar(
      SnackBar(
        content: Text(e.message),
        backgroundColor: PharmaTheme.statusDanger,
        behavior: SnackBarBehavior.floating,
      ),
    );
    return null;
  }
}
