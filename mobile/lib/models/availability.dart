class Slot {
  Slot({
    required this.start,
    required this.end,
    required this.status,
    required this.price,
  });

  final String start;
  final String end;

  /// available, booked, closed, atau past.
  final String status;
  final int price;

  bool get isAvailable => status == 'available';

  factory Slot.fromJson(Map<String, dynamic> json) {
    return Slot(
      start: json['start'] as String,
      end: json['end'] as String,
      status: json['status'] as String,
      price: (json['price'] as num?)?.toInt() ?? 0,
    );
  }
}

class Availability {
  Availability({required this.date, required this.slots});

  final String date;
  final List<Slot> slots;

  factory Availability.fromJson(Map<String, dynamic> json) {
    return Availability(
      date: json['date'] as String,
      slots: ((json['slots'] as List?) ?? [])
          .map((item) => Slot.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }
}