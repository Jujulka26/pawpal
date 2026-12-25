import 'package:flutter/material.dart';
import 'package:pawpal/shared/api.dart';
import 'package:pawpal/shared/helpers.dart';
import 'package:pawpal/screens/submitpetscreen.dart';
import '../models/user.dart';
import '../models/pet.dart';
import '../shared/mydrawer.dart';

class MainScreen extends StatefulWidget {
  final User? user;
  const MainScreen({super.key, required this.user});

  @override
  State<MainScreen> createState() => _MainScreenState();
}

class _MainScreenState extends State<MainScreen> {
  String status = "Loading...";
  List<Pet> petList = [];
  late double screenHeight, screenWidth;
  int numofpage = 1;
  int curpage = 1;
  int numofresult = 0;
  String currentSearch = '';
  int lastRequest = 0;

  @override
  void initState() {
    super.initState();
    loadPets('');
  }

  @override
  Widget build(BuildContext context) {
    screenHeight = MediaQuery.of(context).size.height;
    screenWidth = MediaQuery.of(context).size.width;
    if (screenWidth > 600) {
      screenWidth = 600;
    } else {
      screenWidth = screenWidth;
    }
    return Scaffold(
      appBar: AppBar(
        title: const Text('PawPal'),
        actions: [
          IconButton(
            icon: Icon(Icons.search),
            onPressed: () {
              showSearchDialog();
            },
          ),
          IconButton(
            onPressed: () {
              loadPets('');
            },
            icon: Icon(Icons.refresh),
          ),
        ],
      ),
      body: Center(
        child: SizedBox(
          width: screenWidth,
          child: Column(
            children: [
              petList.isEmpty
                  ? Expanded(
                      child: Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.find_in_page_outlined, size: 64),
                            SizedBox(height: 12),
                            Text(
                              status,
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 18),
                            ),
                          ],
                        ),
                      ),
                    )
                  : Expanded(
                      child: ListView.builder(
                        itemCount: petList.length,
                        itemBuilder: (BuildContext context, int index) {
                          return Card(
                            elevation: 4,
                            margin: const EdgeInsets.symmetric(
                              vertical: 6,
                              horizontal: 8,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Padding(
                              padding: const EdgeInsets.all(16.0),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  // IMAGE
                                  ClipRRect(
                                    borderRadius: BorderRadius.circular(12),
                                    child: Container(
                                      width: screenWidth * 0.28,
                                      height: screenWidth * 0.22,
                                      color: Colors.grey[400],
                                      child: Image.network(
                                        Api.imageUrl(
                                          petList[index].imagePaths?.split(
                                            ",",
                                          )[0],
                                        ),
                                        fit: BoxFit.cover,
                                        errorBuilder:
                                            (context, error, stackTrace) {
                                              return const Icon(
                                                Icons.broken_image,
                                                size: 60,
                                                color: Colors.grey,
                                              );
                                            },
                                      ),
                                    ),
                                  ),
                                  SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        // pet name text
                                        Text(
                                          petList[index].petName.toString(),
                                          style: const TextStyle(
                                            fontSize: 17,
                                            fontWeight: FontWeight.w600,
                                          ),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                        const SizedBox(height: 4),
                                        // description text
                                        Text(
                                          petList[index].description.toString(),
                                          style: const TextStyle(
                                            fontSize: 14,
                                            color: Colors.black87,
                                          ),
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                        const SizedBox(height: 6),
                                        // pet type and category chips
                                        SingleChildScrollView(
                                          scrollDirection: Axis.horizontal,
                                          child: Row(
                                            children: [
                                              Chip(
                                                label: Text(
                                                  petList[index].petType
                                                      .toString(),
                                                  style: const TextStyle(
                                                    fontSize: 12,
                                                    color: Colors.white,
                                                  ),
                                                ),
                                                backgroundColor:
                                                    Colors.deepOrangeAccent,
                                                visualDensity:
                                                    VisualDensity.compact,
                                              ),
                                              const SizedBox(width: 6),
                                              Chip(
                                                label: Text(
                                                  petList[index].category
                                                      .toString(),
                                                  style: const TextStyle(
                                                    fontSize: 12,
                                                    color: Colors.white,
                                                  ),
                                                ),
                                                backgroundColor:
                                                    Colors.blueAccent,
                                                visualDensity:
                                                    VisualDensity.compact,
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),

                                  // TRAILING ARROW BUTTON
                                  IconButton(
                                    onPressed: () {
                                      showDialog(
                                        context: context,
                                        builder: (context) => AlertDialog(
                                          title: Text(
                                            petList[index].petName.toString(),
                                          ),
                                          content: Text(
                                            "Pet Type: ${petList[index].petType}\n"
                                            "Category: ${petList[index].category}\n"
                                            "Description: ${petList[index].description}\n"
                                            "Location: ${locationOf(petList[index])}\n"
                                            "Created at: ${petList[index].createdAt}",
                                          ), // Show full description here
                                          actions: [
                                            TextButton(
                                              onPressed: () =>
                                                  Navigator.pop(context),
                                              child: const Text("Close"),
                                            ),
                                          ],
                                        ),
                                      );
                                    },
                                    icon: const Icon(
                                      Icons.arrow_forward_ios,
                                      size: 18,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
              //pagination builder
              SizedBox(
                height: screenHeight * 0.05,
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: numofpage,
                  scrollDirection: Axis.horizontal,
                  itemBuilder: (context, index) {
                    var color = (curpage - 1) == index
                        ? Colors.red
                        : Colors.black;
                    return TextButton(
                      onPressed: () {
                        loadPets(currentSearch, page: index + 1);
                      },
                      child: Text(
                        (index + 1).toString(),
                        style: TextStyle(color: color, fontSize: 18),
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
      //=========================================================FAB
      floatingActionButton: FloatingActionButton(
        onPressed: () async {
          // button action
          if (isGuest(widget.user)) {
            showLoginRequiredDialog(context);
          } else {
            await Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => SubmitPetScreen(user: widget.user),
              ),
            );
            loadPets('');
          }
        },
        child: Icon(Icons.add),
      ),
      drawer: MyDrawer(user: widget.user),
    );
  }

  // 0.0, 0.0 is saved when the location was not filled in
  String locationOf(Pet pet) {
    final lat = double.tryParse(pet.lat ?? '') ?? 0;
    final lng = double.tryParse(pet.lng ?? '') ?? 0;
    return lat == 0 && lng == 0 ? 'Not given' : '${pet.lat}, ${pet.lng}';
  }

  void showSearchDialog() {
    TextEditingController searchController = TextEditingController();
    showDialog(
      context: context,
      builder: (BuildContext context) {
        return AlertDialog(
          title: Text('Search'),
          content: TextField(
            controller: searchController,
            decoration: InputDecoration(hintText: 'Enter search query'),
          ),
          actions: [
            TextButton(
              child: Text('Cancel'),
              onPressed: () {
                Navigator.of(context).pop();
              },
            ),
            TextButton(
              child: Text('Search'),
              onPressed: () {
                loadPets(searchController.text.trim());
                Navigator.of(context).pop();
              },
            ),
          ],
        );
      },
    );
  }

  Future<void> loadPets(String searchQuery, {int page = 1}) async {
    final request = ++lastRequest;
    currentSearch = searchQuery;
    curpage = page;
    if (isGuest(widget.user)) {
      setState(() => status = "Log in to see and submit your pets");
      return;
    }
    setState(() {
      petList.clear();
      status = "Loading...";
    });
    try {
      final answer = await Api.get('get_my_pets.php', {
        'search': searchQuery,
        'curpage': '$page',
      });
      // A newer search was started while this one was loading
      if (!mounted || request != lastRequest) return;
      setState(() {
        petList = [for (var item in answer['data']) Pet.fromJson(item)];
        numofpage = int.parse(answer['numofpage'].toString());
        numofresult = int.parse(answer['numberofresult'].toString());
        status = searchQuery.isEmpty
            ? "No submissions yet"
            : "No pets found matching your search";
      });
    } on ApiException catch (e) {
      if (!mounted || request != lastRequest) return;
      setState(() => status = e.message);
    }
  }
}
