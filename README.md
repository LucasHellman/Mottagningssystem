# Mottagningssystem

## Security

This project uses PDO prepared statements to prevent SQL injection and escapes user input when displaying it to reduce XSS risks. Database operations are handled in transactions.

This is a prototype and does not yet include authentication, authorization, or CSRF protection. It should not be publicly deployed without additional security measures.
