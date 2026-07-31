# Event Management & Booking System API

A production-ready RESTful API built with Laravel 12 for managing events, bookings, payments, reviews, notifications, reports, and dashboard statistics.

---

## Overview

This project is a complete backend solution for an Event Management & Booking System. It provides secure REST APIs for managing users, events, bookings, payments, reviews, notifications, and reports.

The project follows Laravel best practices with a clean and scalable architecture.

---

## Features

- User Authentication (Register, Login, Logout)
- Email Verification / OTP
- Laravel Sanctum Authentication
- Role-Based Access
- Categories Management
- Events Management
- Booking Management
- Payment Management
- Reviews & Ratings
- Notifications
- Dashboard Statistics API
- Reports API
- RESTful API Architecture
- Form Request Validation
- API Resources
- Custom Exception Handling
- Clean JSON Responses

---

## Tech Stack

- Laravel 12
- PHP 8+
- MySQL
- Laravel Sanctum
- Eloquent ORM
- REST API
- Postman

---

## Installation

```bash
git clone https://github.com/AntonosSamaan/Booking_Api.git

cd Booking_Api

composer install

cp .env.example .env

php artisan key:generate

php artisan migrate

php artisan serve
```

---

## Authentication

The API uses **Laravel Sanctum** for authentication.

Protected endpoints require a valid Bearer Token.

---

## API Modules

- Authentication
- Users
- Categories
- Events
- Bookings
- Payments
- Reviews
- Notifications
- Reports
- Dashboard

---

## Project Structure

```
app/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Notifications/
└── Traits/

database/
routes/
```

---

## API Testing

The API has been tested using **Postman**.

---

## Future Improvements

- Swagger / OpenAPI Documentation
- Unit & Feature Testing
- Docker Support
- CI/CD Pipeline

---

## Author

**Antonos Samaan**

GitHub:
https://github.com/AntonosSamaan

---

## License

This project is licensed under the MIT License.