class SportType {
  SportType({required this.id, required this.name, required this.slug});

  final int id;
  final String name;
  final String slug;

  factory SportType.fromJson(Map<String, dynamic> json) {
    return SportType(
      id: json['id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String,
    );
  }
}

class Venue {
  Venue({
    required this.id,
    required this.name,
    required this.city,
    required this.address,
    required this.openTime,
    required this.closeTime,
    required this.minPrice,
    required this.ratingAvg,
    required this.reviewsCount,
    required this.sports,
  });

  final int id;
  final String name;
  final String city;
  final String address;
  final String openTime;
  final String closeTime;
  final int minPrice;

  /// Null jika tempat ini belum pernah diulas.
  final double? ratingAvg;
  final int reviewsCount;
  final List<SportType> sports;

  factory Venue.fromJson(Map<String, dynamic> json) {
    return Venue(
      id: json['id'] as int,
      name: json['name'] as String,
      city: json['city'] as String,
      address: json['address'] as String,
      openTime: json['open_time'] as String,
      closeTime: json['close_time'] as String,
      minPrice: (json['min_price'] as num?)?.toInt() ?? 0,
      ratingAvg: (json['rating_avg'] as num?)?.toDouble(),
      reviewsCount: (json['reviews_count'] as num?)?.toInt() ?? 0,
      sports: ((json['sports'] as List?) ?? [])
          .map((item) => SportType.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }
}

class Court {
  Court({
    required this.id,
    required this.name,
    required this.surface,
    required this.basePricePerHour,
    required this.sportType,
  });

  final int id;
  final String name;
  final String? surface;
  final int basePricePerHour;
  final SportType sportType;

  factory Court.fromJson(Map<String, dynamic> json) {
    return Court(
      id: json['id'] as int,
      name: json['name'] as String,
      surface: json['surface'] as String?,
      basePricePerHour: (json['base_price_per_hour'] as num?)?.toInt() ?? 0,
      sportType: SportType.fromJson(json['sport_type'] as Map<String, dynamic>),
    );
  }
}

class VenueDetail {
  VenueDetail({
    required this.venue,
    required this.description,
    required this.phone,
    required this.cancellationHours,
    required this.courts,
  });

  final Venue venue;
  final String? description;
  final String? phone;
  final int cancellationHours;
  final List<Court> courts;

  factory VenueDetail.fromJson(Map<String, dynamic> json) {
    return VenueDetail(
      venue: Venue.fromJson(json),
      description: json['description'] as String?,
      phone: json['phone'] as String?,
      cancellationHours: (json['cancellation_hours'] as num?)?.toInt() ?? 24,
      courts: ((json['courts'] as List?) ?? [])
          .map((item) => Court.fromJson(item as Map<String, dynamic>))
          .toList(),
    );
  }
}