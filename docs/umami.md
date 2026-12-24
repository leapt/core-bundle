# Umami

!!! info "New in 6.7"

    The Umami integration is available since version 6.7.

The bundle provides the `umami_tracking_code` Twig function, which displays the [Umami](https://umami.is) tracking
script.

## Usage

Configure the bundle:

```yaml
# config/packages/leapt_core.yaml
leapt_core:
    umami:
        url: '%env(UMAMI_URL)%'
        website_id: '%env(UMAMI_WEBSITE_ID)%'
        domains: '%env(UMAMI_DOMAINS)%'
        performance: true
        exclude_hash: true
```

Define the environment variables:

```dotenv
# .env (keep UMAMI_WEBSITE_ID empty to disable tracking, and define it in production only)
UMAMI_URL=https://umami.example.com
UMAMI_WEBSITE_ID=
UMAMI_DOMAINS=
```

Then call the function in the `<head>` of your template:

```twig
<head>
    {{ umami_tracking_code() }}
</head>
```

Nothing is displayed if `url` or `website_id` is `null` or empty.

## Options

All the options are under the `leapt_core.umami` configuration key:

| Name | Type | Description | Default value |
| ---- | ---- | ----------- | ------------- |
| url | string, null | URL of your Umami instance, without `/script.js`. | `null` |
| website_id | string, null | ID of the website in Umami. | `null` |
| domains | string, null | Only track visits on these hostnames (comma-separated, without spaces). | `null` |
| performance | bool | Collect performance metrics (Core Web Vitals). | `false` |
| exclude_search | bool | Do not collect the query string of the URLs. | `false` |
| exclude_hash | bool | Do not collect the hash of the URLs. | `false` |
| do_not_track | bool | Respect the "Do Not Track" setting of the visitor's browser. | `true` |

All the options accept environment variables; use the `bool` processor for the boolean ones
(e.g. `'%env(bool:UMAMI_PERFORMANCE)%'`).

## Good to know

* Call the function in the `<head>`, especially with Turbo, which executes the scripts of the `<body>` again on each
  navigation.
* `domains` matches the exact hostname: `example.com` does not include `www.example.com`.
* Avoid `exclude_hash` if your website relies on the URL hash (`#`) for its navigation.
* If you use a Content Security Policy, allow the URL of your Umami instance in `script-src` and `connect-src`.
