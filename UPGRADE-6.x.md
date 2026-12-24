Upgrade guide for 6.6
---------------------

* Requires Twig >= 3.29
* The `datalist_theme` & `paginator_theme` Twig tags now follow the same rules as Symfony's `form_theme`. If you pass
  several themes to these tags (or to the `setTheme()` method of the related Twig extensions), reverse their order, as
  the last theme now takes precedence:

  ```diff
  -{% datalist_theme datalist 'my_theme.html.twig' 'base_theme.html.twig' %}
  +{% datalist_theme datalist 'base_theme.html.twig' 'my_theme.html.twig' %}
  ```

Upgrade guide for 6.0
---------------------

* Requires PHP 8.4+
* Requires Symfony 7.4/8.0+
* Removed the PasswordStrength constraint, use the one from Symfony instead
* Removed PasswordStrengthChecker
* Dropped support for doctrine/orm v2
* Requires Twig >= 3.23
* Removed support for endroid/qr-code < 6
