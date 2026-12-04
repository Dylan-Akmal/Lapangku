class PaymentInfo {
  PaymentInfo({
    required this.bankName,
    required this.accountNumber,
    required this.accountHolder,
    required this.amount,
    required this.payBefore,
  });

  final String? bankName;
  final String? accountNumber;
  final String? accountHolder;
  final int amount;
  final String? payBefore;

  factory PaymentInfo.fromJson(Map<String, dynamic> json) {
    return PaymentInfo(
      bankName: json['bank_name'] as String?,
      accountNumber: json['account_number'] as String?,
      accountHolder: json['account_holder'] as String?,
      amount: (json['amount'] as num?)?.toInt() ?? 0,
      payBefore: json['pay_before'] as String?,
    );
  }
}

class Booking {
  Booking({
    required this.id,
    required this.code,
    required this.status,
    required this.bookingDate,
    required this.startTime,
    required this.endTime,
    required this.durationHours,
    required this.totalPrice,
    required this.notes,
    required this.expiresAt,
    required this.courtName,
    required this.venueName,
    required this.paymentInfo,
  });

  final int id;
  final String code;
  final String status;
  final String bookingDate;
  final String startTime;
  final String endTime;
  final int durationHours;
  final int totalPrice;
  final String? notes;
  final String? expiresAt;
  final String? courtName;
  final String? venueName;

  /// Hanya ada selama pemesanan masih menunggu pembayaran.
  final PaymentInfo? paymentInfo;

  bool get isPendingPayment => status == 'pending_payment';

  String get statusLabel => switch (status) {
        'pending_payment' => 'Menunggu pembayaran',
        'confirmed' => 'Terkonfirmasi',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
        _ => status,
      };

  factory Booking.fromJson(Map<String, dynamic> json) {
    final court = json['court'] as Map<String, dynamic>?;
    final venue = court?['venue'] as Map<String, dynamic>?;
    final payment = json['payment_info'] as Map<String, dynamic>?;

    return Booking(
      id: json['id'] as int,
      code: json['code'] as String,
      status: json['status'] as String,
      bookingDate: json['booking_date'] as String,
      startTime: json['start_time'] as String,
      endTime: json['end_time'] as String,
      durationHours: (json['duration_hours'] as num?)?.toInt() ?? 0,
      totalPrice: (json['total_price'] as num?)?.toInt() ?? 0,
      notes: json['notes'] as String?,
      expiresAt: json['expires_at'] as String?,
      courtName: court?['name'] as String?,
      venueName: venue?['name'] as String?,
      paymentInfo: payment == null ? null : PaymentInfo.fromJson(payment),
    );
  }
}