## My system: <KostyumLumina: Costume Rental>

**Developer:** <Jonafe Estrada> (<BSIT-3B>)

### The problem in my own words
Costume shops rent outfits for school programs and Buwan ng Wika events. Sometimes, shop staff have difficulty calculating how much money to return to customers when costumes are returned late or damaged. KostyumLumina will make this easier by recording rentals and returns and automatically calculating the correct deposit refund.


### Roles
| Role | What they can do |
| --- | --- |
| Shop Staff | Add, edit, delete, and manage costumes, rentals, and returns. |
| Customer | View available costumes, reserve costumes, and check their own rentals and refunds. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users | id, name, email, password, role |
| Costumes | id, costume_name, size, daily_rate, deposit, description, availability_status |
| Rentals |  id, customer_id, costume_id, rental_date, due_date, total_amount, status |
| Returns |  id, rental_id, return_date, condition, late_fee, damage_charge, refund_amount |

### Key feature
The system automatically calculates how much deposit the customer will get back after returning the costume. It deducts the late fee and damage charge from the original deposit. It also shows a list of costumes that are currently rented out.

### Rules (who can do what)
- Shop Staff can manage costumes, rentals, and returns.
- Customers can view available costumes and reserve them.
- Customers can only see their own rentals and refunds.
- Shop Staff record the return date and costume condition.
- Late returns have additional fees.

