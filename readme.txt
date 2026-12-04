=== AQUA MECH RO Plant Manager ===
Version: 1.0.0
Requires WordPress 5.8+, PHP 7.4+, MySQL/MariaDB

Sales billing (POS), stock, customers & udhaar, RO plant installations,
purchases & suppliers, expenses, reports and backup for an RO plant shop.
Everything runs inside the WordPress admin.

== Install (online hosting) ==
1. WordPress admin > Plugins > Add New > Upload Plugin.
2. Choose aquamech-ro-manager.zip > Install Now > Activate.
3. A new "AQUA MECH" menu appears in the left sidebar.

== Install (offline, on the shop computer) ==
1. Install XAMPP (or LocalWP) on the shop PC and start Apache + MySQL.
2. Install WordPress in it (e.g. http://localhost/shop).
3. Upload and activate this plugin as above.
4. Bookmark http://localhost/shop/wp-admin/admin.php?page=amro-pos on the desktop.

== First-time setup ==
1. Backup & Settings: shop name, phone, address, logo, invoice printer (80mm or A4).
2. Products & Stock: add RO plants, filters, spare parts. Add "Installation
   Charges" etc. as a Service (no stock).
3. Purchases & Suppliers: add suppliers. Each purchase entry adds stock.
4. Customers: add existing customers with their old udhaar as "Old balance".
5. Users > Add New: give staff the role "RO Shop Cashier", "RO Shop Manager"
   or "RO Technician". Cashiers land on the POS after login and cannot see
   profit, purchase prices, expenses, reports or settings.

== How the numbers work ==
* Sale: stock goes down; any unpaid amount goes to the customer's udhaar.
* Walk-in sales must be paid in full; select a customer to give credit.
* Receive Payment on the customer screen reduces their balance.
* Purchase: stock goes up and the product's purchase price is updated
  (used for profit). Unpaid amount is added to the supplier's payable.
* Deleting an invoice or purchase (admin only) puts the stock back.
* Installations: next service = install date + service interval.
  "Serviced ✓" moves it forward from today. Dashboard lists anything due
  within the reminder days set in Settings.

== Backup ==
Backup & Settings > Download Backup Now saves all shop data as a .json file.
Restore replaces all shop data with the file's contents. Keep weekly copies
on a USB drive or Google Drive.

Deleting the plugin keeps the shop data in the database. Only the staff roles are removed.
