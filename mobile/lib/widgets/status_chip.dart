import 'package:flutter/material.dart';

class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.status, required this.label});

  final String status;
  final String label;

  @override
  Widget build(BuildContext context) {
    late final Color background;
    late final Color foreground;

    switch (status) {
      case 'pending_payment':
        background = const Color(0xFFFEF3C7);
        foreground = const Color(0xFF92400E);
      case 'confirmed':
        background = const Color(0xFFD1FAE5);
        foreground = const Color(0xFF065F46);
      case 'cancelled':
        background = const Color(0xFFFEE2E2);
        foreground = const Color(0xFF991B1B);
      default:
        background = const Color(0xFFE5E7EB);
        foreground = const Color(0xFF4B5563);
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        label,
        style: TextStyle(color: foreground, fontSize: 12, fontWeight: FontWeight.w500),
      ),
    );
  }
}