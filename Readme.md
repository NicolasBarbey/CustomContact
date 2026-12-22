# Custom Contact

> Thelia 3 port (2.0.0) of thelia/custom-contact-module 1.0.14, kept in `local/modules` until a Thelia 3 release is
> published upstream (thelia-modules/CustomContact). Schema identical to 1.0.14. Changes from 1.0.14: Twig back-office,
> front and email templates, `#[Route]` attributes instead of `routing.xml`, access rights checked on every back-office
> action, token-checked deletion in POST, form labels added to the translatable strings instead of replacing them,
> honeypot field and flattened array values on submission, 404 on an unknown form code, the Smarty loops and the
> OpenAPI controller removed.

This module allows you to create custom contact

## Installation

### Manually

* Copy the module into ```<thelia_root>/local/modules/``` directory and be sure that the name of the module is CustomContact.
* Activate it in your thelia administration panel

### Composer

Add it in your main thelia composer.json file

```
composer require thelia/custom-contact-module:~1.0
```

## Usage

To create a new custom contact form : 
go to ***your-site***/admin/module/CustomContact

Each form have : 
* a title
* a code
* a field configuration (look behind)
* the receiver email
* a return url (default : /default_success)

Example basic of field configuration (Json):

```
[
    {
        "label": "Nom",
        "required": false
    },
    {
        "label": "Prénom",
        "required": true
    }
]
```

## Version 2 (Thelia 3.4)

* The forms are listed in the module configuration screen and edited in `/admin/custom_contact`.
* The public form is `/custom_contact/<code>` (Twig templates in `templates/frontOffice/flexy/custom_contact/`).
* The Smarty loops `custom_contact_loop` and `custom_contact_field_loop` are gone.
* A hidden `_customer_email` field is a honeypot: a submission that fills it is ignored.
