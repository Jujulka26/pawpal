class User {
  String? userId;
  String? name;
  String? email;
  String? phone;
  String? regDate;

  User({this.userId, this.name, this.email, this.phone, this.regDate});

  User.fromJson(Map<String, dynamic> json) {
    userId = json['user_id']?.toString();
    name = json['name']?.toString();
    email = json['email']?.toString();
    phone = json['phone']?.toString();
    regDate = json['reg_date']?.toString();
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['user_id'] = userId;
    data['name'] = name;
    data['email'] = email;
    data['phone'] = phone;
    data['reg_date'] = regDate;
    return data;
  }
}
