import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:pawpal/main.dart';
import 'package:pawpal/models/pet.dart';
import 'package:pawpal/models/user.dart';
import 'package:pawpal/screens/adoptionformscreen.dart';
import 'package:pawpal/screens/donationformscreen.dart';
import 'package:pawpal/screens/donationhistoryscreen.dart';
import 'package:pawpal/screens/editprofilescreen.dart';
import 'package:pawpal/screens/loginscreen.dart';
import 'package:pawpal/screens/mainscreen.dart';
import 'package:pawpal/screens/petdetailsscreen.dart';
import 'package:pawpal/screens/profilescreen.dart';
import 'package:pawpal/screens/publiclistingscreen.dart';
import 'package:pawpal/screens/registerscreen.dart';
import 'package:pawpal/screens/submitpetscreen.dart';
import 'package:pawpal/shared/api.dart';
import 'package:shared_preferences/shared_preferences.dart';

const longName = 'Nur Aisyah Siti Maisarah binti Muhammad Zulkarnain Abdullah';

final guest = User(userId: '0', name: 'Guest');
final user = User(
  userId: '2',
  name: longName,
  email: 'a.very.long.address.for.a.small.phone@example.com',
  phone: '0100000002',
);

Map<String, dynamic> petJson(int id, {String category = 'Adoption'}) => {
  'pet_id': id, // a number on purpose: not every server sends text
  'user_id': '1',
  'name': longName,
  'pet_name': 'Pet $id with a rather long name for a small phone',
  'pet_type': 'Rabbit',
  'pet_gender': 'Female',
  'pet_age': '12',
  'pet_health': 'Injured',
  'category': category,
  'description': 'A long description. ' * 20,
  'image_paths': 'uploads/a.jpg,uploads/b.jpg',
  'lat': '0.0',
  'lng': '0.0',
  'created_at': '2026-01-09 06:39:26',
};
Pet pet(String category) => Pet.fromJson(petJson(1, category: category));

http.Response json(Object body, [int status = 200]) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json; charset=utf-8'},
);

/// A pretend server. [answers] replaces the normal answer of a file.
List<http.Request> serve([
  Map<String, http.Response Function(http.Request)> answers = const {},
]) {
  final requests = <http.Request>[];
  Api.client = MockClient((request) async {
    requests.add(request);
    final file = request.url.pathSegments.last;
    if (answers[file] != null) return answers[file]!(request);
    return switch (file) {
      'login_user.php' => json({
        'success': true,
        'token': 'token-1',
        'data': [user.toJson()],
      }),
      'get_user_profile.php' => json({
        'success': true,
        'data': [user.toJson()],
      }),
      'get_my_donations.php' => json({
        'success': true,
        'data': [
          for (final type in ['Food', 'Money'])
            {
              'donation_type': type,
              'pet_name': longName,
              'amount': '5.50',
              'description': 'x' * 200,
              'donation_date': '2026-01-10 00:58:19',
            },
        ],
      }),
      _ when file.endsWith('_pets.php') || file.contains('listing') => json({
        'success': true,
        'data': [for (var id = 1; id <= 10; id++) petJson(id)],
        'numofpage': 2,
        'numberofresult': 12,
      }),
      _ => json({'success': true, 'message': 'Saved'}),
    };
  });
  return requests;
}

void smallPhone(WidgetTester tester) {
  tester.view.physicalSize = const Size(320, 568);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.reset);
}

Future<void> open(WidgetTester tester, Widget screen) async {
  await tester.pumpWidget(MaterialApp(home: screen));
  await tester.pumpAndSettle();
}

Future<void> press(WidgetTester tester, String text) async {
  await tester.ensureVisible(find.text(text).last);
  await tester.tap(find.text(text).last);
  await tester.pumpAndSettle();
}

Future<void> tapLogin(WidgetTester tester) async {
  await tester.tap(find.widgetWithText(ElevatedButton, 'Login'));
  await tester.pumpAndSettle();
}

void main() {
  // The test font is far wider than the real one, so load the real one
  setUpAll(() async {
    final font = File(
      '${Platform.environment['FLUTTER_ROOT']}/bin/cache/artifacts/material_fonts/Roboto-Regular.ttf',
    ).readAsBytes().then(ByteData.sublistView);
    await (FontLoader('Roboto')..addFont(font)).load();
  });

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await Api.savedUser(); // forget the login of the test before
    Api.onSessionExpired = null;
  });

  final screens = <String, Widget Function()>{
    'login': () => const LoginScreen(),
    'register': () => const RegisterScreen(),
    'my pets': () => MainScreen(user: user),
    'public list': () => PublicListingScreen(user: user),
    'pet details': () => PetDetailsScreen(user: user, pet: pet('Adoption')),
    'adoption': () => AdoptionFormScreen(pet: pet('Adoption')),
    'donation': () => DonationFormScreen(pet: pet('Donation Request')),
    'donation history': () => DonationHistoryScreen(user: user),
    'profile': () => ProfileScreen(user: user),
    'edit profile': () => EditProfileScreen(user: user),
    'submit pet': () => SubmitPetScreen(user: user),
  };
  for (final entry in screens.entries) {
    testWidgets('${entry.key} fits a small phone, also with the keyboard', (
      tester,
    ) async {
      smallPhone(tester);
      serve();
      await open(tester, entry.value());
      tester.view.viewInsets = const FakeViewPadding(bottom: 260);
      await tester.pumpAndSettle();
    });
  }

  testWidgets('login saves the token, not the password', (tester) async {
    final requests = serve();
    await open(tester, const LoginScreen());
    await tester.enterText(find.byType(TextField).first, 'a@example.com');
    await tester.enterText(find.byType(TextField).last, 'secret1');
    await tester.tap(find.byType(Checkbox));
    await tapLogin(tester);
    expect(find.byType(MainScreen), findsOneWidget);
    expect(requests.last.headers['Authorization'], 'Bearer token-1');
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('token'), 'token-1');
    expect(prefs.getString('email'), 'a@example.com');
    expect(prefs.getString('password'), null);
  });

  testWidgets('a wrong password and no internet both give a message', (
    tester,
  ) async {
    serve({
      'login_user.php': (_) =>
          json({'success': false, 'message': 'Invalid email or password'}),
    });
    await open(tester, const LoginScreen());
    await tester.enterText(find.byType(TextField).first, 'a@example.com');
    await tester.enterText(find.byType(TextField).last, 'secret1');
    await tapLogin(tester);
    expect(find.text('Invalid email or password'), findsOneWidget);

    ScaffoldMessenger.of(
      tester.element(find.byType(LoginScreen)),
    ).clearSnackBars();
    await tester.pumpAndSettle();
    Api.client = MockClient((_) => throw http.ClientException('offline'));
    await tapLogin(tester);
    expect(find.textContaining('No connection'), findsOneWidget);
  });

  testWidgets('starting without internet offers to try again', (tester) async {
    SharedPreferences.setMockInitialValues({'token': 't', 'password': 'old'});
    Api.client = MockClient((_) => throw http.ClientException('offline'));
    await tester.pumpWidget(const MainApp());
    await tester.pumpAndSettle(const Duration(seconds: 3));
    expect(find.text('Try again'), findsOneWidget);
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('password'), null);

    serve();
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle(const Duration(seconds: 3));
    expect(find.byType(MainScreen), findsOneWidget);
  });

  testWidgets('an expired login goes back to the login page', (tester) async {
    SharedPreferences.setMockInitialValues({'token': 'old'});
    serve({
      'get_user_profile.php': (_) =>
          json({'success': false, 'message': 'Please log in again'}, 401),
    });
    await tester.pumpWidget(const MainApp());
    await tester.pumpAndSettle(const Duration(seconds: 3));
    expect(find.byType(LoginScreen), findsOneWidget);
    expect((await SharedPreferences.getInstance()).getString('token'), null);
  });

  testWidgets('logout tells the server and forgets the login', (tester) async {
    final requests = serve();
    SharedPreferences.setMockInitialValues({'token': 'mine'});
    await Api.savedUser();
    await open(tester, MainScreen(user: user));
    await tester.tap(find.byTooltip('Open navigation menu'));
    await tester.pumpAndSettle();
    await press(tester, 'Logout');
    await press(tester, 'Logout');
    expect(find.byType(LoginScreen), findsOneWidget);
    expect(requests.last.url.path, endsWith('logout_user.php'));
    expect(requests.last.headers['Authorization'], 'Bearer mine');
    expect((await SharedPreferences.getInstance()).getString('token'), null);
  });

  testWidgets('a failed registration keeps the form open', (tester) async {
    serve({
      'register_user.php': (_) =>
          json({'success': false, 'message': 'Email already registered'}),
    });
    await open(tester, const RegisterScreen());
    final fields = find.byType(TextField);
    for (final (index, text) in [
      'Ann',
      'a@example.com',
      '0100000001',
      'secret1',
      'secret1',
    ].indexed) {
      await tester.enterText(fields.at(index), text);
    }
    await press(tester, 'Register');
    await press(tester, 'OK');
    expect(find.text('Email already registered'), findsOneWidget);
    expect(find.text('Registering...'), findsNothing);
    expect(find.byType(RegisterScreen), findsOneWidget);
  });

  testWidgets('a guest is asked to log in before adopting or donating', (
    tester,
  ) async {
    final requests = serve();
    for (final (category, button) in [
      ('Adoption', 'Request to Adopt'),
      ('Donation Request', 'Make a Donation'),
    ]) {
      await open(tester, PetDetailsScreen(user: guest, pet: pet(category)));
      await press(tester, button);
      expect(find.text('Login Required'), findsOneWidget);
      await press(tester, 'Cancel');
    }
    await open(tester, MainScreen(user: guest));
    expect(find.textContaining('Log in to see'), findsOneWidget);
    expect(requests, isEmpty);
  });

  testWidgets('a donation is sent once, without a user id', (tester) async {
    final requests = serve();
    await open(tester, DonationFormScreen(pet: pet('Donation Request')));
    await tester.tap(find.text('Money'));
    await tester.pumpAndSettle();
    await press(tester, 'Food');
    await tester.enterText(find.byType(TextField).last, '2kg & more');
    await press(tester, 'Submit Donation');
    await press(tester, 'OK');
    expect(requests.single.bodyFields, {
      'pet_id': '1',
      'donation_type': 'Food',
      'description': '2kg & more',
    });
  });

  testWidgets('paging keeps the search, and special characters work', (
    tester,
  ) async {
    final requests = serve();
    await open(tester, PublicListingScreen(user: user));
    await tester.enterText(find.byType(EditableText).first, 'a&b #1');
    await tester.testTextInput.receiveAction(TextInputAction.done);
    await tester.pumpAndSettle();
    await tester.tap(find.text('2'));
    await tester.pumpAndSettle();
    expect(requests.last.url.queryParameters, {
      'search': 'a&b #1',
      'curpage': '2',
    });
  });

  testWidgets('leaving while the list is loading causes no error', (
    tester,
  ) async {
    Api.client = MockClient((_) async {
      await Future.delayed(const Duration(seconds: 1));
      return json({'success': true, 'data': []});
    });
    await tester.pumpWidget(MaterialApp(home: PublicListingScreen(user: user)));
    await tester.pumpWidget(const SizedBox());
    await tester.pump(const Duration(seconds: 2));
  });
}
