<p align="center">
  <a href="https://rentalvod.dawidolko.pl/"><img src="docs/readme/share-banner.jpg" alt="RentalVOD: the home page with the most rented film, Charade, on a sign framed with bulbs, above a band with the name and rentalvod.dawidolko.pl" width="100%"></a>
</p>

<p align="center">
  <a href="https://www.youtube.com/watch?v=uPIp8MLDDec"><img src="docs/readme/banner.webp" alt="RentalVOD: stills of nine films from the sample catalogue" width="100%"></a>
</p>

# RentalVOD: Project Documentation

An online film rental service in Laravel: a catalogue with filters, a cart with rental dates, loyalty points, referral codes, friends who recommend films, and an admin panel in which the recommendation rule itself can be rewritten.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Hoa Ruler](https://img.shields.io/badge/Hoa%20Ruler-rule%20engine-444444)
![License](https://img.shields.io/badge/License-MIT-green)

**Author:** Dawid Olko  
**Course and Year:** Computer Science, 2nd Year, Full-time (3.5-year)  
**Project Topic:** VOD Movie Rental Platform (LARAVEL)  
**Live demo:** [rentalvod.dawidolko.pl](https://rentalvod.dawidolko.pl)  
**Video:** [walkthrough on YouTube](https://www.youtube.com/watch?v=uPIp8MLDDec), recorded before the new look of version 3.1 and the films of version 4  
**Documentation:** [PDF](docs/Documentation.pdf) · [DOCX](docs/Documentation.docx) · [software engineering](docs/software-engineering/Documentation.pdf)

## Table of Contents

1. [Introduction](#1-introduction)
    - Scope of the Application
    - Main Technical Elements
2. [Tools and Technologies](#2-tools-and-technologies)
    - Laravel Framework
    - Database
    - Database Server Connection Configuration
    - Frontend
    - Middleware
    - Controllers
    - Models
    - Services
    - Data Validation
    - Data Seeding
3. [Database](#3-database)
    - ERD Diagram
    - Description of the Database Solutions
        - MOVIES
        - USERS
        - LOANS
        - LOAN_MOVIE
        - OPINIONS
        - CATEGORIES
        - PREMIUM_MOVIES
        - REFERRAL_CODES
        - LOYALTY_POINTS
        - RECOMMENDATIONS
        - FRIENDSHIPS
    - Migrations
    - Seeders
    - Description of an Example Relationship in Models
4. [GUI](#4-gui)
    - Description of the User Interface
    - Main Application Views
5. [Running the Application](#5-running-the-application)
    - Requirements
    - Steps for the First Run
    - Steps for Subsequent Runs
6. [Application Functionalities](#6-application-functionalities)
    - Login and Registration
    - Browsing Resources
    - Administration Management
    - Functionalities for Logged-in Users
    - Movie Rental Process
7. [Data Validation](#7-data-validation)
    - Validation for Various Request Types
8. [The Recommendation Rule Engine](#8-the-recommendation-rule-engine)
9. [Project Structure](#9-project-structure)

## 🎬 Video on YouTube

<a href="https://www.youtube.com/watch?v=uPIp8MLDDec">
  <img src="docs/img/youtube.png" alt="Watch the RentalVOD walkthrough on YouTube: the home page with the carousel and the categories" width="50%">
</a>

---

## 1. Introduction

This project involves the creation of a web application for renting VOD (Video on Demand) movies using the Laravel framework. The application is designed for a small business that rents movies online. Users can browse the catalog of available movies, rent them for a specified period, and manage their orders and personal data. The application automates the entire movie rental process, including cost calculation, promotion handling, and loyalty points awarding.

### Scope of the Application

The application includes the following functionalities:

1. **User Registration and Login:**

    - Only registered and logged-in users can access the full features of the application, such as renting movies.
    - New users can register on their own, and after registration, they gain access to their account.

2. **Movie and Order Management by the Administrator:**

    - The administrator can add, edit, and delete movies in the database.
    - The administrator also manages orders and can update or delete user data.

3. **Business Process Automation:**

    - The application automatically calculates the rental cost of movies, taking into account dynamic promotional prices.
    - Awarding loyalty points for rentals and managing their balance is automated.
    - Automatic handling of movie availability and other catalog management operations.

4. **Functionalities for Users:**

    - Users can browse available movies using various filters and sorting options.
    - They can add movies to a cart, rent them, and manage their orders.
    - Users have access to their profile, where they can edit their data and view their rental history.

5. **User Interface:**

    - The application features a responsive user interface designed using the Blade templating engine.
    - The interface includes various elements such as forms, buttons, lists, and dynamic elements to enhance the user experience.

6. **Security:**
    - The application implements authentication and authorization mechanisms to ensure the security of user data.
    - All sensitive operations are secured, and access to administrative functions is restricted to authorized users.

### Main Technical Elements

-   **Framework:** Laravel 12.x (the project was started on Laravel 11)
-   **Database:** MySQL
-   **Front-end:** Blade (templates), CSS, JavaScript
-   **Backend:** PHP, Laravel
-   **Other Technologies:** Faker (for data seeding and table migrations), Bootstrap (for interface styling)

The "RentalVOD" application is designed to provide ease of use for both customers and administrators. Automating many business processes greatly simplifies the management of orders and the movie catalog, enhancing the overall efficiency of the system.

---

## 2. Tools and Technologies

### Laravel Framework

Laravel is a popular web application framework based on PHP, created by Taylor Otwell. It is an advanced tool that enables rapid and efficient development of scalable web applications using modern programming techniques and design patterns, which facilitates writing clean and maintainable code.

In this project, we use Laravel version 12.x (upgraded from 11.x), which offers numerous functionalities and improvements over previous versions. Laravel is distributed under the MIT license, allowing free use, modification, and distribution. The official Laravel documentation is available on the [Laravel Docs](https://laravel.com/docs) website.

### Database

The application uses the MySQL database engine. MySQL is open-source software available under the GNU General Public License (GPL). You can download the latest version of MySQL from the [MySQL Downloads](https://dev.mysql.com/downloads/) page.

#### Database Server Connection Configuration

To configure the connection to the MySQL server, edit the `config/database.php` configuration file. In this file, the `connections` section allows you to define connection settings for different environments (e.g., development, production).

**Example MySQL connection configuration:**

```php
'connections' => [
    'mysql' => [
        'driver' => 'mysql',
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'laravel'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'strict' => true,
        'engine' => null,
    ],
],
```

Set the appropriate values for the `host`, `port`, `database`, `username`, and `password` parameters according to your MySQL server configuration. The values themselves belong in the `.env` file (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`); `.env.example` is already set to a local `rentalVOD` database.

### Frontend

The application uses Blade as its templating engine for generating HTML views. Blade is easy to use yet powerful, allowing full use of PHP without the complications of other templating engines. Combined with CSS and JavaScript, it provides a dynamic and responsive user interface.

### Middleware

In Laravel, middleware is used to perform intermediary tasks during the processing of HTTP requests. In this project, middleware is used to check user permissions, for example, verifying if the user is an administrator (`IsAdmin`), keeping administrators out of the cart (`CheckNotAdmin`) and making sure every user has a loyalty points account (`EnsureUserHasLoyaltyPoints`). `SecurityHeaders` adds the content security policy and the other security headers to every answer.

### Controllers

Controllers in Laravel organize the application logic and handle HTTP requests. For example, an `AdminController` might manage users and movies.

### Models

Models in Laravel are responsible for database interactions. A sample `Movie` model might look like this:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    // Model code here
}
```

### Services

The application uses services that contain business logic, such as calculating dynamic movie prices (`MovieService`) and choosing the recommended movies (`RecommendationService`).

### Data Validation

Laravel offers an easy way to validate data using form requests. For example, validation for adding a new movie might be written as:

```php
public function rules()
{
    return [
        'title' => 'required|string|max:255',
        'description' => 'required|string',
        // additional rules...
    ];
}
```

### Data Seeding

To load sample data into the database, seeders are used. The project has one seeder per table (categories, movies, users, roles, loans, opinions, friends).

The sample catalogue is one file, [`database/data/films.json`](database/data/films.json): 40 films, 34 out of copyright in the United States and six open movies of the Blender Foundation (CC BY), each with its facts, a poster, photographs or frames, and for 33 of them a recording. `MoviesSeeder`, the film page, the player, the credits page and [CREDITS.md](CREDITS.md) all follow it, and a test checks that every file it names is there. The pictures are in `public/storage/films/`; the recordings are in `storage/app/films/`, outside the public folder, because only a customer who has rented a film may play it. The rentals are counted back from the day of seeding.

A sample seeder based on a factory might be:

```php
public function run()
{
    \App\Models\Movie::factory(50)->create();
}
```

Each of the above technical elements and tools is carefully integrated into the application, ensuring smooth operation, ease of maintenance, and future scalability.

---

## 3. Database

### ERD Diagram

![ERD diagram of the rentalvod database with its tables and foreign keys](docs/img/ERD.png)

### Description of the Database Solutions

**VOD MOVIE RENTAL:**  
The rental service for which the database is prepared is called RentalVOD.

**MOVIES:**  
The `movies` table stores all movies with key data about each. The `available` column indicates whether a movie is available for rental ("available", stored as `dostępny`) or currently rented ("unavailable", stored as `niedostępny`). The table also contains columns such as `title`, `description`, `director`, `release_year`, `price_day`, `img_path`, and `category_id`, and the promotion columns `old_price`, `super_promo_price`, and `last_promo_update`. The optional columns `original_title`, `country` and `starring` hold more facts, and `media` names the film's entry in the sample catalogue, which gives it pictures and a recording.

**USERS:**  
The `users` table stores information about users who have registered on the platform. It includes detailed user data such as `first_name`, `last_name`, `email`, `address`, `password`, `birth_date`, `role_id` (for user permissions, pointing to the `roles` table), and `avatar`. Loyalty points are kept in their own table.

**LOANS:**  
The `loans` table records rental information including the start date (`start`), end date (`end`), rental status (`status`), and rental price (`price`). The `user_id` column stores the identifier of the user who made the rental.

**LOAN_MOVIE:**  
This pivot table connects the `loans` and `movies` tables, allowing the storage of which movies were rented in a particular transaction. It contains the `loan_id` and `movie_id` columns, which form the link between these tables.

**OPINIONS:**  
The `opinions` table stores user reviews of rented movies. It includes columns such as `content` (review text), `movie_id`, and `user_id` to link the review to the appropriate movie and user.

**CATEGORIES:**  
The `categories` table stores information about movie categories. The `species` column holds the category name.

**PREMIUM_MOVIES:**  
This table stores information about movies upgraded to premium quality by the user. It contains `user_id`, `movie_id`, and timestamps, showing when the premium upgrade was purchased.

**REFERRAL_CODES:**  
This table contains attributes like `user_id`, `code`, and timestamps. Each user has their own promotional code; when someone registers using that code, the owner of the code receives 20 loyalty points on their account.

**LOYALTY_POINTS:**  
The `loyalty_points` table records the loyalty points for a user account, which can be exchanged for premium quality or used to rent a movie (50 points each). Attributes include `user_id`, `points`, and timestamps.

**RECOMMENDATIONS:**  
This table represents movies recommended by friends. It includes attributes such as `user_id`, `friend_id`, `movie_id`, `status`, and timestamps.

**FRIENDSHIPS:**  
The `friendships` table stores `user_id`, `friend_id`, and `status`. It is used for managing friend connections.

### Migrations

Migrations in Laravel are used to manage the database structure. They allow you to create, modify, and delete tables and other database elements using PHP code, which simplifies managing the database during project development.

Each migration extends the `Migration` class and contains two methods: `up()` and `down()`. The `up()` method is executed when running the migration to create the database structure, while the `down()` method is executed when rolling back the migration to remove the previously created elements.

### Seeders

Seeders in Laravel are used to fill database tables with sample data. They are useful during testing and development as they allow quick loading of initial data. Seeders are particularly handy when sample data is needed for testing, system initialization, or demonstration purposes.

### Description of an Example Relationship in Models

Between the `movies` and `loans` tables, there exists a many-to-many relationship via the `loan_movie` pivot table. This relationship allows one movie to be included in many rentals, and one rental to contain many movies.

In the `Movie` model, a `loans()` method is defined to establish a many-to-many relationship with the `Loan` model using the `belongsToMany()` method. It specifies the pivot table `loan_movie` and sets the appropriate foreign key names.

Similarly, in the `Loan` model, a `movies()` method is defined to establish the relationship with the `Movie` model. This method also uses `belongsToMany()`, specifies the `loan_movie` pivot table, and sets the corresponding foreign key names.

By defining these relationships, you can easily access the related movies for a given rental via the `movies` attribute on a `Loan` object, and vice versa.

---

## 4. GUI

### Description of the User Interface

The user interface (GUI) of the "VOD Movie Rental" application is designed with ease of use and aesthetics in mind. The application uses Blade as the templating engine, enabling dynamic generation of HTML views and seamless integration with the Laravel backend. The entire interface is built using modern front-end technologies, such as Bootstrap for styling and JavaScript for dynamic interactions.

### Main Application Views

| | |
| --- | --- |
| ![Home page: the most rented film on a sign framed with bulbs, the genres and the ten most rented films](docs/screenshots/home.webp) | ![Catalogue: film cards with a still, the genre, the year, the director, the price for a day and the rating](docs/screenshots/catalogue.webp) |
| ![Film page: the poster, the facts, the price and the gallery of stills](docs/screenshots/film.webp) | ![Player: a fragment of Charade with Polish captions](docs/screenshots/player.webp) |
| ![Customer's profile in the dark theme: rentals with their dates, prices and a button to watch](docs/screenshots/profile.webp) | ![Administrator's list of films with posters, prices and availability](docs/screenshots/admin.webp) |

1. **Home Page (`home.blade.php`):**  
   The home page is the first view a user sees upon entering the application. It includes:

    - **Header:** Contains the application logo and navigation links to different sections.
    - **Marquee:** The most rented movie with a wide still, lit up like the sign over a cinema door.
    - **Categories:** A strip of genres, each with a still from its best rated movie; it leads to the catalogue filtered by the genre.
    - **How Much Time, Which Years:** Movies grouped by length and by decade, for a person who does not know yet what to watch.
    - **Movie List:** A presentation of selected movies currently available for rental. Movies are shown as cards with an image, title, category, director, release year, and rating.
    - **The 10 Most Rented Movies:** A ranked row of posters with the number of rentals.
    - **Loyalty Card:** Five fields for the points on the way to a free movie; a signed-in customer sees their own.
    - **Recommended Movies Section:** A section displaying movies that are most frequently recommended by users.

2. **Login (`auth/login.blade.php`) and Registration (`auth/register.blade.php`) Pages:**  
   These views allow users to log into the application and register new accounts:

    - **Login Form:** Allows users to enter their email and password to access their account.
    - **Registration Form:** Enables new users to create an account by providing details such as first name, last name, email, address, password, and an optional referral code.

3. **Administrator Panel (`admin/index.blade.php` and the other views in `admin/`):**  
   The administrator panel is accessible only to users with administrator privileges and includes tools for managing the application:

    - **User Management:** A view that allows the administrator to view, edit, and delete user accounts.
    - **Movie Management:** A view that enables adding new movies, editing existing movies, and deleting movies from the database.
    - **Order Management:** A view for reviewing and managing orders placed by users.
    - **Admin Settings:** A view for enabling/disabling promotions and configuring the algorithm for recommended movies.

4. **User Profile Page (`user/profile.blade.php`):**  
   The user profile page allows users to view and edit their personal data and rental history:

    - **User Data:** A section displaying basic user information with options to edit it.
    - **Rental History:** A list of movies rented by the user, including details such as rental and return dates and rental status.

5. **Cart (`user/cart.blade.php`):**  
   The cart view allows users to see the movies added to their cart, manage rental dates, and finalize orders:

    - **Movie List in Cart:** Displays all movies in the cart with their price and selected rental dates.
    - **Finalize Order Button:** Allows the user to proceed to the checkout.

6. **Movie Detail Page (`movies/show.blade.php`):**  
   The detailed movie view displays complete information about a selected movie:

    - **Movie Information:** Includes the title, the original title, description, director, cast, country, release year, rating, category, and rental price.
    - **Gallery:** The poster and the stills, enlarged one after another with the arrows on the screen or on the keyboard.
    - **User Reviews:** A section showing reviews from other users who have rented the movie, with the option to add a review.
    - **Add to Cart Button:** Allows the user to add the movie to their cart for rental.

7. **Terms and Conditions Page (`regulamin.blade.php`):**  
   A page displaying the terms and conditions that govern the use of the service and the rental conditions.

8. **Player (`loans/show.blade.php`, `loans/premium.blade.php`):**  
   Plays a rented movie on the days of the rental: a recording from this server with Polish captions wherever speech can be heard, or a YouTube video for a movie that the administrator added with its identifier.

9. **Credits Page (`credits.blade.php`, `/zrodla`):**  
   Who made every picture and recording of the sample catalogue, where it comes from and under which licence.

### Styling and Responsiveness

The application is fully responsive, meaning the interface adapts to different screen sizes—from desktop computers to mobile devices. The styling is implemented using Bootstrap, ensuring a consistent and aesthetically pleasing appearance across all elements.

### Dynamic Elements

-   **JavaScript:** Used for handling dynamic elements such as carousels, forms, action buttons, and other interactive components.
-   **Animations:** Subtle animations add a dynamic touch to the interface, enhancing the overall user experience.

---

## 5. Running the Application

### Requirements

1. **XAMPP Package:**  
   XAMPP includes the Apache server, MySQL database, and PHP interpreter, all essential for running a Laravel application. You can download XAMPP from the [XAMPP Download](https://www.apachefriends.org/download.html) page.

2. **Composer:**  
   Composer is a dependency management tool for Laravel. It is used to install all necessary libraries and dependencies. Download Composer from the [Composer Download](https://getcomposer.org/download/) page.

3. **Visual Studio Code:**  
   Visual Studio Code is a popular code editor that facilitates code editing. Download it from the [VS Code Download](https://code.visualstudio.com/Download) page.

### Steps for the First Run

1. **Start XAMPP:**

    - After installing XAMPP, launch it and enable the MySQL and Apache modules.
    - XAMPP provides a graphical interface for easy management of server services.

2. **Navigate to the Project Folder and Run `start.bat`:**

    - In the project folder, there is a file named `start.bat` that automates the configuration and launch of the application.
    - Open the project folder and run `start.bat` as an administrator. For macOS and Linux, use the `start.sh` file (navigate to the correct path in the directory tree and run `bash start.sh`; it expects XAMPP in its default location). This script performs the following operations:

        - Creates the `rentalVOD` database.
        - Copies the configuration file `.env.example` to `.env`.
        - Installs all dependencies via `composer install`.
        - Requires additional packages such as `stripe/stripe-php`, `bensampo/laravel-enum`, and `hoa/ruler`.
        - Generates the application key using `php artisan key:generate`.
        - Migrates the database and seeds initial data using `php artisan migrate:fresh --seed`.
        - Installs the `barryvdh/laravel-ide-helper` package to enhance the development experience.
        - Launches the local development server using `php artisan serve`.
        - Opens the browser at [http://127.0.0.1:8000](http://127.0.0.1:8000).
        - Opens the project in Visual Studio Code.

3. **Run the Built-in Development Server:**
    - Once `start.bat` (or `start.sh`) has been executed, the application should be accessible at [http://127.0.0.1:8000](http://127.0.0.1:8000).

### Running Without XAMPP

Any PHP 8.2 with Composer and any MySQL 8 or MariaDB will do:

```bash
git clone https://github.com/dawidolko/RentalVOD-Project-Laravel.git
cd RentalVOD-Project-Laravel
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

A Docker setup (application on port 8000, MySQL on 3307) is described in [.tools/docker](.tools/docker/README.md).

**Updating an installation with the older sample catalogue.** `php artisan migrate` adds the new columns and changes no film: the old films keep their drawn covers and play from YouTube as before. `php artisan migrate:fresh --seed` replaces the whole database, with every account and rental in it, by the new sample data.

The public demo, one small container with SQLite that is reset every night, is described in [deploy](deploy/README.md).

### Steps for Subsequent Runs

1. **Navigate to the Project Directory:**

    - Open a terminal or command prompt.
    - Change to the directory containing the Laravel project.

2. **Run the Built-in Development Server:**
    - Start the development server with the command:
    ```bash
    php artisan serve
    ```
    - The application will then be available at [http://127.0.0.1:8000](http://127.0.0.1:8000).

---

## 6. Application Functionalities

### Login and Registration

**Login:**

-   On the login page, the user is prompted to enter their email address and password.
-   The entered data is validated for correct format and verified against the database to ensure an account with the provided credentials exists.
-   If the data is correct, the user is redirected to the protected area of the application, where they can access their account.
-   If the data is incorrect, an error message is displayed and the user is prompted to re-enter their login credentials.

**Registration:**

-   On the registration page, the user is asked to provide their email, first name, last name, a valid address, and password.
-   The provided data is validated for proper format and checked for uniqueness (e.g., ensuring the email is not already in use).
-   The information is saved to the database along with the login credentials.
-   Upon successful registration, the user is automatically logged in and redirected to the home page.

**Example Users:**

-   **Administrator:** the first account (Jan Kowalski) created by `database/seeders/UsersSeeder.php`.
-   **Regular User:** the second account (Anna Nowak) and all the following ones in the same seeder.

The e-mail addresses and passwords of these local sample accounts are in the seeders; see [`database/seeders/UsersSeeder.php`](database/seeders/UsersSeeder.php).

### Browsing Resources

**Home Page:**

-   The home page opens with the most rented movie and the genres.
-   It helps to choose by the length of the movie and by its decade, and shows the ten most rented movies and a selection of movies available today.

**Movie Catalog:**

-   Users can browse the full movie catalog using filters by category, length, decade and today's price, and sort it by release year, rating or length.
-   A search function allows users to find movies based on keywords, also by the original title and the cast.

**Movie Details:**

-   Each movie has a detailed page displaying complete information such as description, director, cast, release year, rating, and availability, with a gallery of pictures and similar movies.
-   A movie that cannot be rented now stays in the catalogue and says so.
-   Users can add reviews and view reviews submitted by others.

**Terms and Conditions:**

-   A dedicated page displays the terms and conditions governing the use of the service and rental policies.

### Administration Management

**CRUD for Movies:**

-   **Adding Movies:** The administrator can add new movies to the database by filling out a form with the movie details.
-   **Editing Movies:** The administrator can edit existing movies by updating their data.
-   **Deleting Movies:** The administrator can remove movies from the database.

**User Management:**

-   **Editing Users:** The administrator can modify existing user data and view the orders of each user. New accounts are created through the registration form.
-   **Deleting Users:** The administrator can delete user accounts.

**Rental Management:**

-   **Viewing Orders:** The administrator can view all orders placed by users, their status, and the rental details.
-   **Settings:** The administrator can switch promotions on and off, set a super-promotion price for a single movie, and change the rule that chooses the recommended movies.

### Functionalities for Logged-in Users

**User Profile:**

-   Logged-in users can access their profile to view and edit their personal information and rental history.
-   Options are available to update personal data and change the password. A new password signs out every other device.
-   A person without a picture of their own is shown by initials on a colour that comes from the name, the same in the header, the profile, reviews and the admin tables.

**Cart:**

-   Users can add movies to the cart, manage rental dates, and finalize their orders.
-   One rental lasts at most 14 days and cannot start in the past.
-   The cart displays a list of movies, the total rental price, and the selected rental dates.

**Reviews:**

-   Users can submit reviews for rented movies, which are visible to other users.
-   They can also view and manage their own reviews.

### Movie Rental Process

**Adding to Cart:**

-   The user adds movies to the cart by selecting the desired rental dates.
-   The cart calculates and displays the total rental price based on the number of days and the selected movies.

**Finalizing the Order:**

-   After confirming the cart, the user proceeds to the checkout, which charges the current price of each movie, the same one the cart showed.
-   A user with at least 50 loyalty points pays with points: 50 points cover one movie. Otherwise the rental is saved at its full price and earns 10 points. The project is a demonstration, so no real card payment is taken.

**Rental History:**

-   A movie plays on the days of the rental, for the person who rented it.
-   The user can view their rental history, check the status of their orders, and review details of each rental.

---

## 7. Data Validation

In the "VOD Movie Rental" application, data validation is a crucial component that ensures the correctness and security of operations performed by users. Laravel provides a robust validation mechanism to easily define rules for various types of requests.

### Validation for Various Request Types

The rules live in `app/Http/Requests`. The application shows the error messages in Polish; they are translated here.

1. **Add Category Request (`AddCategoryRequest`):**  
   **Description:** Request to add a new movie category.  
   **Validation Rules:**

    - `genre`: required, string, maximum 255 characters, unique in the `categories` table (column `species`).  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'genre' => 'required|string|max:255|unique:categories,species',
        ];
    }
    ```

2. **Add Movie Request (`AddMovieRequest`):**  
   **Description:** Request to add a new movie to the database.  
   **Validation Rules:**

    - `title`: required, string, maximum 255 characters.
    - `description`: required, string.
    - `category_id`: required, integer, must exist in the `categories` table.
    - `director`: required, string, maximum 100 characters.
    - `original_title`, `starring`: optional, string, maximum 255 characters.
    - `country`: optional, string, maximum 100 characters.
    - `release_year`: required, integer, from 1800 to 2155.
    - `duration`: required, integer (minutes), from 0 to 500.
    - `rate`: required, numeric, from 0 to 10.
    - `video_path`: required, a YouTube identifier: letters, digits, `-` and `_`.
    - `price_day`: required, numeric, minimum 0.
    - `available`: required, one of the values: "dostępny" (available), "niedostępny" (unavailable).
    - `img_path`: optional, image file (see the example), maximum size 2048 kB.  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|integer|exists:categories,id',
            'director' => 'required|string|max:100',
            'original_title' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'starring' => 'nullable|string|max:255',
            'release_year' => 'required|integer|min:1800|max:2155',
            'duration' => 'required|integer|min:0|max:500',
            'rate' => 'required|numeric|min:0|max:10',
            'video_path' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,20}$/'],
            'price_day' => 'required|numeric|min:0',
            'available' => 'required|in:dostępny,niedostępny',
            'img_path' => 'nullable|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ];
    }
    ```

3. **Authenticate Request (`AuthenticateRequest`):**  
   **Description:** Request for user login.  
   **Validation Rules:**

    - `email`: required, valid email format, maximum 255 characters.
    - `password`: required, string, maximum 255 characters. Only signing up and changing the password check how strong it is.  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
    ```

4. **Change Password Request (`ChangePasswordRequest`):**  
   **Description:** Request to change the user's password.  
   **Validation Rules:**

    - `current_password`: required, string.
    - `new_password`: required, string, from 8 to 72 characters, different from the current one, must include lowercase and uppercase letters, digits, and a special character, with confirmation.  
      **Error Messages:**
    - `new_password.min`: "The password must be at least 8 characters long."
    - `new_password.confirmed`: "Password confirmation does not match."
    - `new_password.regex`: "The password must include at least one uppercase letter, one lowercase letter, one digit, and one special character."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'current_password' => 'required|string',
            'new_password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password',
                'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[@$!%*#?&]/'],
        ];
    }
    ```

5. **Register Request (`RegisterRequest`):**  
   **Description:** Request to register a new user.  
   **Validation Rules:**

    - `first_name`: required, string, maximum 100 characters, letters only.
    - `last_name`: required, string, maximum 100 characters, letters only.
    - `email`: required, valid email format, maximum 255 characters, unique in the `users` table.
    - `password`: required, confirmation required, from 8 to 72 characters, must include lowercase and uppercase letters, digits, and a special character.
    - `address`: required, string, maximum 255 characters.  
      **Error Messages:**
    - `first_name.required`: "First name is required."
    - `last_name.required`: "Last name is required."
    - `email.required`: "Email address is required."
    - `email.email`: "Please provide a valid email address."
    - `email.unique`: "The provided email address is already in use."
    - `password.required`: "Password is required."
    - `password.confirmed`: "Passwords do not match."
    - `password.min`: "The password must be at least 8 characters long."
    - `password.regex`: "The password must include lowercase and uppercase letters, digits, and a special character."
    - `address.required`: "Address is required."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'first_name' => 'required|string|max:100|alpha',
            'last_name' => 'required|string|max:100|alpha',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                'max:72',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/'
            ],
            'address' => 'required|string|max:255',
            'referral_code' => 'nullable|string|max:40',
        ];
    }
    ```

6. **Store Opinion Request (`StoreOpinionRequest`):**  
   **Description:** Request to add a new movie review.  
   **Validation Rules:**

    - `content`: required, from 1 to 1000 characters.
    - `movie_id`: required, must exist in the `movies` table.  
      **Error Messages:**
    - `content.required`: "The review content is required."
    - `content.min`: "The review content must be at least 1 character."
    - `movie_id.required`: "Movie ID is required."
    - `movie_id.exists`: "The specified movie does not exist."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'content' => 'required|string|min:1|max:1000',
            'movie_id' => 'required|integer|exists:movies,id',
        ];
    }
    ```

7. **Update Address Request (`UpdateAddressRequest`):**  
   **Description:** Request to update the user's address.  
   **Validation Rules:**

    - `address`: required, string, maximum 255 characters.  
      **Error Messages:**
    - `address.required`: "Address is required."
    - `address.max`: "Address may not be longer than 255 characters."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'address' => 'required|string|max:255',
        ];
    }
    ```

8. **Update Avatar Request (`UpdateAvatarRequest`):**  
   **Description:** Request to update the user's avatar.  
   **Validation Rules:**

    - `avatar`: required, image file, formats: jpeg, png, webp, maximum 2048 kB and 4000 by 4000 pixels.  
      **Error Messages:**
    - `avatar.required`: "You must select a file."
    - `avatar.image`: "The file must be an image."
    - `avatar.mimes`: "Only JPG, PNG and WEBP files are allowed."
    - `avatar.max`: "The maximum file size is 2048 kB."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'avatar' => 'required|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ];
    }
    ```

9. **Update Cart Request (`UpdateCartRequest`):**  
   **Description:** Request to update the rental dates in the cart.  
   **Validation Rules:**

    - `start`: required, date, today or later.
    - `end`: required, date, the same as `start` or later, and at most 14 days in total.  
      **Error Messages:**
    - `start.required`: "Start date is required."
    - `start.date`: "Start date must be a valid date."
    - `end.required`: "End date is required."
    - `end.date`: "End date must be a valid date."
    - `end.after_or_equal`: "End date cannot be earlier than the start date."  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'start' => 'required|date_format:Y-m-d|after_or_equal:today',
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start', function ($attribute, $value, $fail) {
                $start = strtotime((string) $this->string('start'));
                if ($start && strtotime((string) $value) >= strtotime('+'.self::MAX_DAYS.' days', $start)) {
                    $fail('Film można wypożyczyć najwyżej na '.self::MAX_DAYS.' dni.');
                }
            }],
        ];
    }
    ```

10. **Update Movie Request (`UpdateMovieRequest`):**  
    **Description:** Request to update movie details.  
    **Validation Rules:**

    - `title`: required, string, maximum 255 characters.
    - `description`: required, string.
    - `director`: required, string, maximum 100 characters.
    - `original_title`, `starring`: optional, string, maximum 255 characters.
    - `country`: optional, string, maximum 100 characters.
    - `release_year`: required, integer, from 1800 to 2155.
    - `duration`: required, integer (minutes), from 0 to 500.
    - `rate`: required, numeric, from 0 to 10.
    - `video_path`: a YouTube identifier: letters, digits, `-` and `_`. Required for a movie that can be rented and has no recording of its own.
    - `price_day`: required, numeric, minimum 0.
    - `available`: required, one of the values: "dostępny" (available), "niedostępny" (unavailable).
    - `category_id`: required, integer, must exist in the `categories` table.
    - `img_path`: optional, image file (see the example), maximum size 2048 kB.  
      **Example Code:**

    ```php
    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'director' => 'required|string|max:100',
            'original_title' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'starring' => 'nullable|string|max:255',
            'release_year' => 'required|integer|min:1800|max:2155',
            'duration' => 'required|integer|min:0|max:500',
            'rate' => 'required|numeric|min:0|max:10',
            'video_path' => [Rule::requiredIf(fn () => $this->needsYouTube()), 'nullable', 'string', 'regex:/^[A-Za-z0-9_-]{6,20}$/'],
            'price_day' => 'required|numeric|min:0',
            'available' => 'required|in:dostępny,niedostępny',
            'category_id' => 'required|integer|exists:categories,id',
            'img_path' => 'nullable|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ];
    }
    ```

11. **Update User Request (`UpdateUserRequest`):**  
    **Description:** Request to update user information.  
    **Validation Rules:**
    - `first_name`: required, string, maximum 100 characters.
    - `last_name`: required, string, maximum 100 characters.
    - `email`: required, valid email, maximum 255 characters, unique in the `users` table except for the user being edited.
    - `address`: required, string, maximum 255 characters.  
      **Example Code:**
    ```php
    public function rules()
    {
        $userId = $this->route('id');

        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email,' . $userId,
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'
            ],
            'address' => 'required|string|max:255',
        ];
    }
    ```

12. **Other Requests:**  
    `RecommendMovieRequest` (`friend_id` must be a number), `SendFriendRequest` (`email`; the answer is the same whether the account exists or not), `SetSuperPromoPriceRequest` (`super_promo_price`: numeric, minimum 0) and `UpdateRuleRequest` (`rate` from 0 to 10, `recommendations_count` from 0 to 1000).

### Summary

The validation mechanisms in the "VOD Movie Rental" application ensure that the data entered by users is correct and secure at every stage of the application. This helps the application run smoothly and safely, minimizing errors and providing a positive user experience.

---

## 8. The Recommendation Rule Engine

Instead of a fixed `where rate > 4`, the rule is a Hoa\Ruler expression held in the cache. The administrator edits its thresholds in the settings screen and the catalogue starts recommending by the new rule without a deploy.


```php
// app/Services/RecommendationService.php
$rule = Cache::get('recommendation_rule', 'movie["rate"] > 4 and movie["recommendations_count"] > 0');

foreach ($movies as $movie) {
    $context = new Context();
    $context['movie'] = $movie->toArray();

    if ($this->ruler->assert($rule, $context)) {
        $recommended[] = $movie;
    }
}
```

The admin screen writes a new expression through `setRule($rate, $recommendationsCount)`; the top five are then sorted by how many recommendations each film received. Swapping the rule never touches a controller.

---

## 9. Project Structure

```
RentalVOD-Project-Laravel/
├── app/
│   ├── Http/Controllers/
│   │   ├── HomeController.php                # landing page, terms, sitemap
│   │   ├── MoviesController.php              # catalogue, film page, search
│   │   ├── UsersController.php               # profile, basket, checkout, loans
│   │   ├── OpinionController.php             # ratings and reviews
│   │   ├── FriendshipController.php          # requests, accept, decline
│   │   ├── MovieRecommendationController.php # recommending a film to a friend
│   │   └── AdminController.php               # users, films, orders, settings, promotions
│   ├── Models/
│   │   ├── Movie.php   PremiumMovie.php   Category.php
│   │   ├── Loan.php    Opinion.php        Recommendation.php
│   │   ├── LoyaltyPoint.php   ReferralCode.php   Friendship.php
│   │   └── User.php    Role.php
│   ├── Services/RecommendationService.php    # the Hoa\Ruler engine
│   └── Support/FilmMedia.php                 # pictures and recordings of the sample catalogue
├── database/
│   ├── data/films.json                       # the sample catalogue: facts, pictures, recordings, licences
│   ├── migrations/
│   └── seeders/
├── public/storage/films/                     # posters, stills and frames of the sample catalogue
├── storage/app/films/                        # recordings and captions, only for customers who rented the film
├── resources/views/                          # movies, loans, admin, auth, layouts
└── docs/                                     # documentation, ERD, software engineering
```

## 🛠️ Versions

| Technology            | Version | Role                                                       |
| --------------------- | ------- | ---------------------------------------------------------- |
| **Laravel**           | 12      | Routing, Eloquent, Blade, middleware, validation.          |
| **PHP**               | 8.2     | Runtime.                                                   |
| **MySQL**             | 8       | Catalogue, loans, opinions, friendships, points.           |
| **hoa/ruler**         | 2.17    | The editable recommendation rule.                          |
| **bensampo/laravel-enum** | 6.11 | Typed statuses instead of loose strings.                   |
| **stripe/stripe-php** | 16.5    | Installed for a payment integration; not called by the application yet. |
| **Bootstrap**         | 5.3     | Layout and components.                                     |

---

## ♿ Accessibility

An accessibility panel in the corner of every page changes text size, contrast, font and motion, and remembers the choice on the device. It sits on top of the markup and does not replace accessible markup.

## ❤️ Support

Like the project? You can support it with [GitHub Sponsors](https://github.com/sponsors/dawidolko) or [Buy Coffee](https://buycoffee.to/dawidolko).

## 📄 License

The application code is MIT © [Dawid Olko](https://dawidolko.pl). Fonts and images keep their own terms, listed in [CREDITS.md](CREDITS.md).
