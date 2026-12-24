# Configuration Reference

```yaml
# config/packages/leapt_core.yaml
leapt_core:
    upload_dir: '%kernel.project_dir%/public'
    datalist:
        themes:
            - '@LeaptCore/Datalist/datalist_grid_layout.html.twig'
    google_analytics: # deprecated since 6.5, will be removed in 7.0
        tracking_id: null
        domain_name: auto
        allow_linker: false
        debug: false
    google_tags_manager: # deprecated since 6.5, will be removed in 7.0
        id: null
    facebook: # deprecated since 6.5, will be removed in 7.0
        app_id: null
    paginator:
        template: '@LeaptCore/Paginator/paginator_default_layout.html.twig'
    honeypot:
        enabled_globally: false
        field_name: repeat_email
        css_class: d-none
    recaptcha:
        public_key:  'your_public_key'
        private_key: 'your_private_key'
        enabled: true
        verify_host: false
        locale_key: '%kernel.default_locale'
        locale_from_request: false
        ajax: false
        api_host: www.google.com
        hide_badge: false
        score_threshold: 0.5
        http_proxy:
            host: null
            port: null
            auth: null
    umami:
        url: null
        website_id: null
        domains: null
        performance: false
        exclude_search: false
        exclude_hash: false
        do_not_track: true
```
