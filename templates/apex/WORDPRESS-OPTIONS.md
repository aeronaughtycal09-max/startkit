# WordPress options for “Apex Motorsport — Launching soon”

This template declares **31 editable controls** for the DebutDeck
WordPress plugin (Phase 2). Anything not listed here is locked — layout, typography,
colours, animation and section order cannot be changed from WordPress.

Template: `velocity-launch`  
Manifest schema: `launchkit.wp-manifest/1`  
Generated: 2026-11-21T19:39:12.857Z

## Email marketing

Credentials are **never** stored in this template. The WordPress administrator
connects a provider under **DebutDeck → Connections**, where the API key is kept in
`wp_options` and never rendered into the page.

Allowed providers: mailchimp, sendgrid, brevo, convertkit, mailerlite, activecampaign, klaviyo, hubspot, getresponse, webhook

## Editable controls

### Launch date

When the countdown ends and the page flips to live.

| Control | Type | Required |
|---|---|---|
| Launch date & time | date | no |

### Text & headings

Every text field on the page, one control each.

| Control | Type | Required |
|---|---|---|
| Browser tab title | text | yes |
| Eyebrow / kicker | text | no |
| Main heading | longtext | yes |
| Sub-heading | longtext | no |
| Subscribe button label | text | no |
| Email field placeholder | text | no |
| Form heading | text | no |
| Form note | text | no |
| Footer note | text | no |
| Brand name | text | no |
| Services heading | text | no |
| FAQ heading | text | no |
| Progress caption | text | no |

### Show / hide sections

Turn whole blocks off without deleting their content.

| Control | Type | Required |
|---|---|---|
| Countdown | toggle | no |
| Signup form | toggle | no |
| Social icons | toggle | no |
| Services | toggle | no |
| FAQ | toggle | no |
| Launch progress bar | toggle | no |
| Add-to-calendar row | toggle | no |
| Announcement bar | toggle | no |
| Floating contact button | toggle | no |
| Privacy & Terms links | toggle | no |

### Social links

Add, remove and re-point social icons.

| Control | Type | Required |
|---|---|---|
| Social links | socials | no |

### Logo & brand

Swap the logo or change the brand name.

| Control | Type | Required |
|---|---|---|
| Logo image | logo | no |

### Background media

Swap the background image, video or mobile crop.

| Control | Type | Required |
|---|---|---|
| Background image | media | no |
| Mobile background | media | no |

### Favicon & tab

Change the browser tab icon and title.

| Control | Type | Required |
|---|---|---|
| Favicon | favicon | no |

### Email provider

Connect the signup form to an email marketing service.

| Control | Type | Required |
|---|---|---|
| Email marketing connection | esp | no |
| Notification recipient | text | no |

## Locked

- layout
- grid-columns
- typography
- colour-palette
- animations
- entrance-effects
- textures
- section-order
- countdown-style
- button-shape
