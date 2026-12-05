class Review {
  Review({
    required this.id,
    required this.bookingId,
    required this.rating,
    required this.comment,
    required this.userName,
    required this.createdAt,
  });

  final int id;
  final int? bookingId;
  final int rating;
  final String? comment;
  final String? userName;
  final String? createdAt;

  factory Review.fromJson(Map<String, dynamic> json) {
    return Review(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int?,
      rating: (json['rating'] as num?)?.toInt() ?? 0,
      comment: json['comment'] as String?,
      userName: json['user_name'] as String?,
      createdAt: json['created_at'] as String?,
    );
  }
}