# Paginator

The Paginator will help you iterate and paginate items.

It is provided in two versions: `ArrayPaginator` and `DoctrineORMPaginator`,
available under the `Leapt\CoreBundle\Paginator` namespace. The docs will explain how to use
the Doctrine ORM one, but it is easy to apply for the ArrayPaginator as well.

![Example of Bootstrap 5 paginator](images/paginator-demo.webp "Example of Bootstrap 5 paginator")  
*Example of Bootstrap 5 paginator*

## Usage

```php
use Leapt\CoreBundle\Paginator\DoctrineORMPaginator;

// Get your QueryBuilder from some repository
$queryBuilder = $this->newsRepository->getActiveQueryBuilder();
$currentPage = $request->query->get('page', 1);

$paginator = new DoctrineORMPaginator($queryBuilder->getQuery());
$paginator
    ->setLimitPerPage(10)
    ->setRangeLimit(10)
    ->setPage($currentPage);

// Use it directly or pass it to Twig Template
// Direct iteration is possible as it is Traversable
foreach ($paginator as $news) {
    // ...
}
```

## Twig usage

As you can do it using PHP, you can also iterate on the Paginator to use/render items.

The `paginator_widget` function will render the pagination, if there are more than one page available.

```twig
{% if paginator|length > 0 %}
    {% for news in paginator %}
        {{ include('news/_item.html.twig') }}
    {% endfor %}
    
    {{ paginator_widget(paginator) }}
{% else %}
    <p>There are no news available.</p>
{% endif %}
```

## Twig Pagination

Three pagination templates are provided by the bundle (but you can of course create your own):

- `@LeaptCore/Paginator/paginator_default_layout.html.twig` (default)
- `@LeaptCore/Paginator/paginator_bootstrap3_layout.html.twig` (deprecated since 6.5, will be removed in 7.0)
- `@LeaptCore/Paginator/paginator_bootstrap4_layout.html.twig`
- `@LeaptCore/Paginator/paginator_bootstrap5_layout.html.twig`

You can override the pagination template locally (like you would do for form themes):

```twig
{% paginator_theme paginator '@LeaptCore/Paginator/paginator_bootstrap5_layout.html.twig' %}
```

As with form themes, your theme only has to define the blocks you want to customize: the default theme is used for the
other ones. You can also use several themes, in which case the last one takes precedence:

```twig
{% paginator_theme paginator 'base_theme.html.twig' 'my_theme.html.twig' %}
```

Use the `only` keyword if you don't want to fall back to the default theme:

```twig
{% paginator_theme paginator with ['my_theme.html.twig'] only %}
```

Or globally, in the configuration:

```yaml
# config/packages/leapt_core.yaml
leapt_core:
    paginator:
        template: '@LeaptCore/Paginator/paginator_bootstrap5_layout.html.twig'
```

## Fetching a collection

If your query joins a `to-many` association (and therefore returns duplicate root
entities), `DoctrineORMPaginator` needs to fetch the join collection separately. This is
controlled by the second constructor argument, which defaults to `true` (matching the
previous behaviour of the bundle).

Pass `false` if your query does not join any `to-many` association, to avoid an
unnecessary extra query:

```php
$paginator = new DoctrineORMPaginator($queryBuilder->getQuery(), fetchJoinCollection: false);
```

Internally, `DoctrineORMPaginator` uses `Doctrine\ORM\Tools\Pagination\OffsetPaginator`
on `doctrine/orm` 3.7+, and transparently falls back to the deprecated `Paginator` class
on older versions, so it works with any supported `doctrine/orm` version.
