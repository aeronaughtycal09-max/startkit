# WordPress options for “NEON RAIN — Sign On Soon”

This template declares **12 editable controls** for the LaunchKit
WordPress plugin. Anything not listed here is locked — layout, element order, backgrounds
and rain, typography, colours, countdown styles, form delivery (SMTP/CAPTCHA), referral
and incentives, and the footer notes cannot be changed from WordPress.

Template: `neon-rain`
Manifest schema: `launchkit.wp-manifest/1`
Builder: LaunchKit Studio 1.1.0
Generated: 2026-12-09T18:50:16.185Z

## How to use

1. In WordPress, install and open the **LaunchKit** plugin.
2. **Template → Import** this ZIP (or just `manifest.json` + `index.html`).
3. Edit the values under **LaunchKit → Content**; they apply on the next page load.

## Launch date

Changing the launch date moves the countdown, the calendar buttons and the expiry state.
Times are wall-clock in the site's timezone.

## Logo

The logo control applies when the page uses an image logo in the header. The default
text wordmark is intentionally left alone.

## Email marketing & delivery

Credentials are never stored in this template. SMTP passwords, API keys and CAPTCHA
secrets stay out of the page and out of the manifest; the signup form keeps its delivery
mode exactly as exported.

## Editable controls

### Launch date

When the countdown ends — the whole page follows.

| Control | Type | Required |
|---|---|---|
| Launch date & time | date | yes |

### Text & headings

The words a site owner most often needs to change.

| Control | Type | Required |
|---|---|---|
| Headline — line 1 | text | no |
| Headline — line 2 | text | no |
| Signup button label | text | no |
| Email field placeholder | text | no |

### Show / hide sections

Turn whole blocks off without deleting their content.

| Control | Type | Required |
|---|---|---|
| Countdown tubes | toggle | no |
| Signup form | toggle | no |
| Social links row | toggle | no |

### Social links

Add, remove and re-point the links under the form.

| Control | Type | Required |
|---|---|---|
| Social links | socials | no |

### Logo & brand

Swap the image logo (text wordmarks are unchanged).

| Control | Type | Required |
|---|---|---|
| Logo image | logo | no |

### Page title & meta

The browser tab title and the search description.

| Control | Type | Required |
|---|---|---|
| Browser tab title | text | yes |
| Meta description | longtext | no |

## Locked

- layout
- element-order
- backgrounds-and-rain
- typography
- colour-palette
- countdown-styles
- form-fields
- form-delivery
- smtp-captcha-credentials
- referral-and-incentives
- progress-and-services-faq
- announcement-and-footer-notes
