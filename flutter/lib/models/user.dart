class AppUser {
  AppUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.isAdmin = false,
    this.totalBalance,
    this.status,
  });

  final int id;
  final String name;
  final String email;
  final String? phone;
  final bool isAdmin;
  final num? totalBalance;
  final String? status;

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: int.tryParse('${json['id']}') ?? 0,
      name: (json['name'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      phone: json['phone']?.toString(),
      isAdmin: json['is_admin'] == true || json['is_admin'] == 1 || '${json['is_admin']}' == '1',
      totalBalance: json['total_balance'] is num
          ? json['total_balance'] as num
          : num.tryParse('${json['total_balance'] ?? ''}'),
      status: json['status']?.toString(),
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'phone': phone,
        'is_admin': isAdmin,
        'total_balance': totalBalance,
        'status': status,
      };

  AppUser copyWith({num? totalBalance}) => AppUser(
        id: id,
        name: name,
        email: email,
        phone: phone,
        isAdmin: isAdmin,
        totalBalance: totalBalance ?? this.totalBalance,
        status: status,
      );
}
