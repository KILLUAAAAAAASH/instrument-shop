# TODO: Activity Log Management + AI Chatbot

## Activity Log Management
- [x] 1. Create migration for `activity_logs` table (user_id, email, name, event, description, ip_address, user_agent, created_at)
- [x] 2. Create `ActivityLog` model
- [x] 3. Create `ActivityLogger` service helper
- [x] 4. Log authentication events in `AuthController` (login, admin_login, register, email_verified, logout)
- [x] 5. Log admin/system actions in `AdminController` (instruments, stock, bookings, invoices, announcements, settings)
- [x] 6. Log customer booking actions in `BookingController` (create, cancel) and `PaymentController` (pay)
- [x] 7. Add routes for activity log page (with filters/search)
- [x] 8. Add `activityLogs()` method to `AdminController` with filtering/search support
- [x] 9. Create `resources/views/admin/activity-logs.blade.php` (with filter/search UI)
- [x] 10. Add navigation link in `admin/dashboard.blade.php`

## AI Chatbot for Customers
- [x] 11. Create chatbot widget (frontend) for the storefront
- [x] 12. Add backend endpoint to handle chatbot queries
- [x] 13. Wire chatbot into storefront layout (welcome.blade.php)

## Follow-up
- [x] Run `php artisan migrate` (completed successfully)
