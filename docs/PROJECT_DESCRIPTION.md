# Hospital Laboratory Management System
# MUGANYIZI ROBINAH  24/U/4892/GIM

## Project Description

# Introduction, Purpose, and Users                                                 

The Hospital Laboratory Management System is an information system designed to
support the administrative and laboratory work involved in handling patient
laboratory tests. It provides a shared system for recording patients, creating
test orders, tracking specimens, entering and reviewing results, and managing
invoices. The project includes both a browser-based website and a mobile
application so that staff can access the system through different devices.

In a laboratory, information is created at several stages. A patient must be
registered, the required tests must be selected, a specimen must be collected,
and results must be recorded and checked before they are released. When these
activities are managed using separate paper records or disconnected tools, it
can be difficult to locate information, follow the progress of an order, and
identify which staff member performed an action. This project brings these
activities together in one system and stores their records in a central
database.

The main purpose of the system is to help authorized staff manage laboratory
work more consistently. It provides a record of patients and their orders,
shows the status of work, associates results with the tests that were requested,
and supports billing and reporting. The system is intended as an academic
prototype and demonstration of a client-server application. It is not a
replacement for professional clinical judgment or a certified medical
laboratory information system.

The system has several user roles, each with a different set of responsibilities:

- **Administrator:** manages staff accounts and approvals, test catalog
  information, system settings, and audit records.
- **Receptionist:** registers patients, creates orders, follows order progress,
  and works with invoices and payments.
- **Doctor:** creates or reviews their orders and accesses verified results
  associated with their patients.
- **Laboratory technician:** works with the laboratory order queue, records
  specimen collection, and enters test results.
- **Pathologist:** reviews submitted results and verifies them before they are
  treated as authorized results.

Patients are represented as records in the system rather than staff accounts.
Their demographic information is connected to laboratory orders, results, and
invoices. Access to screens and actions is limited according to a user's role.
For example, the mobile application's navigation is role-filtered, while the
backend separately checks authorization for API actions.

### System Design and Main Workflows

The project uses a client-server design with three main parts. The website is
built with PHP and HTML/CSS and communicates with MySQL through PDO. The mobile
application is built with React Native and Expo and communicates with the PHP
API using HTTP requests and JSON. The API validates requests, checks
authentication and permissions, performs database operations, and sends
responses to the mobile application. Both clients use the same MySQL database,
so records entered through one client are intended to be available through the
other.

The database, named `hospital_lab_system`, stores the information required by
the application. Its tables cover users and roles, doctors, patients,
departments, sample types, the test catalog, laboratory orders, the tests
attached to each order, collected samples, results, invoices, audit logs, rate
limits, system settings, and notifications. The order-to-test relationship is
stored through a linking table because one order can contain several tests.
Results are linked to those requested tests so that staff can see which
investigation a result belongs to.

The principal workflow begins when a patient record is created or selected.
An authorized staff member then creates an order and selects one or more tests.
The order is initially pending. A technician can record a specimen type and
collection details, after which the order is marked as sample collected.
Laboratory staff can enter numeric test results. The application compares a
result with the configured reference range and stores a normal, abnormal, or
critical classification. This classification is a software aid for the
prototype and must not be interpreted as a clinically validated diagnostic
rule.

Submitted results remain in draft status until a pathologist verifies them.
Verified results are locked from ordinary result-entry changes, and doctors
can access verified results for their own orders. The system records the staff
member and time associated with result entry and verification. It also
generates notifications for selected events, such as a critical result
requiring review or a result becoming verified.

The billing workflow allows an invoice to be associated with an order and
patient. Staff can record unpaid, partial, or paid status and the paid amount;
the application checks that a recorded amount does not exceed the invoice
total. Reports summarize orders and financial activity, and the website can
export an order report as a CSV file. Users can also update their profile
details, while administrators can review recorded audit events.

Orders can be cancelled by authorized users while they are still active. The
system records the cancellation reason, the staff member responsible, and the
time of cancellation. Completed or already-cancelled orders cannot be
cancelled again. These workflow states provide a simple way to track progress
from order creation through specimen handling and result authorization.

### Security, Benefits, Limitations, and Conclusion

The project includes basic security practices suitable for an academic
prototype. User passwords are stored as password hashes rather than plain text.
Website sessions are used for browser authentication, while the mobile
application sends a bearer token with authenticated API requests. The backend
checks the user's role before allowing protected actions. Database operations
use PDO prepared statements in the main application paths, and web forms use
CSRF protection. Audit records provide a history of selected administrative
and laboratory actions.

The system offers several practical benefits. It centralizes patient,
laboratory, and billing records; makes it easier for staff to follow order
status; separates responsibilities between user roles; and provides a
consistent connection between an order, its requested tests, and their
results. The shared website and mobile application demonstrate how the same
backend can serve users through different interfaces. The project also
demonstrates database relationships, authentication, authorization, form
validation, API communication, and reporting.

There are important limitations to acknowledge. The application is designed
for local development with XAMPP and Expo and has not been certified for use
with real clinical decisions or sensitive patient records. Production
deployment would require HTTPS, secure server-side configuration of database
credentials, stronger token expiry and revocation, secure device storage for
mobile credentials, and comprehensive security and privacy testing.
Password-reset delivery and some notification behavior are prototype-level
features and should be connected to approved communication services before
real-world use. Result classifications and reference ranges also require
review by qualified laboratory professionals.

The project should be demonstrated with test data rather than a database dump
containing real people's names, contact details, password hashes, or tokens.
Before sharing the application, the database should be sanitized and
development logs and generated files should be excluded from the submission.
The setup instructions should be followed carefully because the fresh-install
SQL script recreates the database; existing data should be backed up before
using that script.

In conclusion, the Hospital Laboratory Management System is a dual-client
prototype that organizes key laboratory operations in a shared database. It
connects patient registration, test ordering, specimen collection, result
entry and verification, invoicing, reporting, and staff administration in a
single workflow. Its architecture and features provide a foundation for
demonstrating how a laboratory system can be designed, while its limitations
make clear what additional validation and security work would be necessary
before deployment in a real healthcare environment.
