# 🚀 Event Management & Booking System API

A production-ready RESTful API built with **Laravel 12** for managing events, bookings, payments, and user authentication.

This project follows Clean Architecture principles and demonstrates backend best practices including authentication, validation, API documentation, QR code generation, payment workflow, and reporting.

---

## ✨ Features

- 🔐 JWT Authentication
- 📧 Email Verification (OTP)
- 👥 Role-Based Authorization
- 🎫 Event Management
- 🗂️ Category Management
- 📅 Booking System
- 📱 QR Code Generation
- ✅ QR Code Check-in Verification
- 💳 Payment Integration
- 🔔 Notifications
- ⭐ Reviews & Ratings
- 📊 Dashboard Statistics API
- 📄 Reports (PDF & CSV)
- 🔍 Search & Filtering
- 📚 Interactive API Documentation (Scramble / OpenAPI)

---

## 🛠 Tech Stack

- Laravel 12
- PHP 8+
- MySQL
- JWT Authentication
- Postman
- Scramble (OpenAPI)
- Git & GitHub

---

## 📂 Project Structure

```
app/
 ├── Http/
 │   ├── Controllers/
 │   ├── Requests/
 │   └── Resources/
 ├── Models/
 ├── Services/
 ├── Repositories/
 ├── Notifications/
 ├── Traits/
 └── Exceptions/

routes/
database/
```

---

## 📚 API Documentation

After running the project locally:

```
http://127.0.0.1:8000/docs/api
```

Interactive API documentation is powered by **Scramble (OpenAPI)**.

---

## ⚙️ Installation

```bash
git clone https://github.com/AntonosSamaan/Booking_Api.git

cd Booking_Api

composer install

cp .env.example .env

php artisan key:generate

php artisan migrate --seed

php artisan serve
```

---

## 📮 Main API Modules

- Authentication
- Categories
- Events
- Bookings
- Reviews
- Notifications
- Payments
- Reports
- Dashboard

---

## 📷 Screenshots

### API Documentation

> <img width="1901" height="919" alt="Screenshot_31-7-2026_144158_127 0 0 1" src="https://github.com/user-attachments/assets/0ba3ed36-ec48-4bc7-8aaf-31074c3d40fe" />
.

### QR Code Generation

> <img width="1920" height="1030" alt="bookings qr-image - انطونيوس سمعان&#39;s Workspace 7_31_2026 2_36_22 PM" src="https://github.com/user-attachments/assets/6d4fe6c4-1cff-485b-a73e-d581c2e9e088" />
.


---

## 🎯 Learning Outcomes

This project helped me practice:

- RESTful API Design
- Clean Architecture
- Repository Pattern
- Service Layer
- API Resources
- Form Request Validation
- Custom Exception Handling
- JWT Authentication
- QR Code Generation
- Payment Workflow
- Interactive API Documentation

---

## 👨‍💻 Author

**Antonios Samaan**

Backend Laravel Developer

GitHub:
https://github.com/AntonosSamaan

LinkedIn:
(Add your LinkedIn profile here)

---

## ⭐ If you like this project

Give it a ⭐ on GitHub if you found it useful.
