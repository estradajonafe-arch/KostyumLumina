## My system: <KostyumLumina: Costume Rental>

**Developer:** <Jonafe Estrada> (<BSIT-3B>)

### The problem in my own words
Costume rental shops often manage their costumes, customer information, and rental transactions manually, which can lead to misplaced records, double bookings, and difficulty tracking available costumes. Customers may also experience delays when checking costume availability and rental schedules. KostyumLumina aims to simplify costume rental management by providing an organized system for managing costumes, reservations, customers, and rental transactions.


### Roles
| Role | What they can do |
| --- | --- |
| Admin | Manage user accounts, costumes, categories, rental transactions, reservations, and system records. |
| Customer | Browse available costumes, view costume details, make rental reservations, and track rental status. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users | id, name, email, password, role, contact_number, address|
| Costumes | id, costume_name, category_id, description, size, price, image, availability_status |
| Categories | id, category_name, description |

### Key feature
KostyumLumina automatically checks costume availability and rental date conflicts before accepting a reservation. This validation must also be implemented in PHP on the server side, not only in React, because users could bypass frontend restrictions and submit conflicting reservations directly to the backend.

### Rules (who can do what)
- Only the Admin can add, edit, delete, and manage costume listings, categories, and user accounts.
- Customers can browse costumes, view availability, and submit their own rental reservations.
- Customers can only view and manage their own reservations, while the Admin can view and manage all reservations.