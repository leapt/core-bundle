# Data lists

The Datalist component will help you create powerful data lists and lets you:

- Specify a data source (bundle provides datasource handlers for arrays and Doctrine ORM)
- Define all the fields (data) you want
- Create filters to narrow the search
- Paginate automatically (using the [Paginator](paginator.md) defined earlier)

| Grid layout example | Tiled layout example |
| --- | --- |
| ![Example of grid datalist layout](images/datalist-grid-demo.webp "Example of grid datalist layout") | ![Example of tiled datalist layout](images/datalist-tiled-demo.webp "Example of tiled datalist layout") |

## Create your first Data list

The following example creates a paginated list of News (10 per page), ordered by descending publication date.

It will display a search filter, two fields (title and publicationDate), and a link to update the news.

??? example "Example"
    ```php
    namespace App\Controller;
    
    use App\Entity\News;
    use App\Repository\NewsRepository;
    use Leapt\CoreBundle\Datalist\Action\Type\SimpleActionType;
    use Leapt\CoreBundle\Datalist\DatalistFactory;
    use Leapt\CoreBundle\Datalist\Datasource\DoctrineORMDatasource;
    use Leapt\CoreBundle\Datalist\Field\Type\DateTimeFieldType;
    use Leapt\CoreBundle\Datalist\Field\Type\TextFieldType;
    use Leapt\CoreBundle\Datalist\Filter\Type\SearchFilterType;
    use Leapt\CoreBundle\Datalist\Type\DatalistType;
    use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
    use Symfony\Component\HttpFoundation\Request;
    use Symfony\Component\HttpFoundation\Response;
    
    final class NewsController extends AbstractController
    {
        public function __construct(
            private DatalistFactory $datalistFactory,
            private NewsRepository $newsRepository,
        ) {
        }
        
        public function index(Request $request): Response
        {
            $queryBuilder = $this->newsRepository->createQueryBuilder('e')
                ->orderBy('e.publicationDate', 'DESC');
            
            $datalist = $this->datalistFactory->createBuilder(DatalistType::class, [
                    'limit_per_page' => 10,
                    'data_class'     => News::class,
                ])
                ->addField('title', TextFieldType::class, [
                    'label' => 'news.title',
                ])
                ->addField('publicationDate', DateTimeFieldType::class, [
                    'label'  => 'news.publication_date',
                    'format' => 'Y/m/d',
                ])
                ->addFilter('title', SearchFilterType::class, [
                    'label'         => 'news.title',
                    'search_fields' => ['e.title'],
                ])
                ->addAction('update', SimpleActionType::class, [
                    'route'  => 'app_news_update',
                    'label'  => 'content.index.update',
                    'params' => ['id' => 'id'],
                ])
                ->getDatalist();
    
            $datalist->setRoute($request->attributes->get('_route'))
                ->setRouteParams($request->query->all());
            $datasource = new DoctrineORMDatasource($queryBuilder);
            $datalist->setDatasource($datasource);
            $datalist->bind($request);
            
            return $this->render('news/index.html.twig', [
                'datalist' => $datalist,
            ]);
        }
    }
    ```

???+ tip "Tip"
    You can also lighten your controller by [creating a custom Datalist class](data_lists/custom_data_list.md).

???+ tip "Tip"
    By default, `DoctrineORMDatasource` assumes the query may join a `to-many` association and fetches the
    join collection separately when paginating (see [Fetching a collection](paginator.md#fetching-a-collection)).
    If your query does not join any `to-many` association, call `$datasource->setFetchJoinCollection(false)`
    before passing it to the Datalist, to avoid an unnecessary extra query.

## Render the Data list

```twig
{% if datalist is empty %}
    No news available.
{% else %}
    {{ datalist_widget(datalist) }}
{% endif %}
```

The data list is built using the `@LeaptCore/Datalist/datalist_grid_layout.html.twig` by default, but you can
of course create your own. Here are the templates provided by the bundle:

- `@LeaptCore/Datalist/datalist_grid_layout.html.twig` (default)
- `@LeaptCore/Datalist/datalist_tiled_layout.html.twig`
- `@LeaptCore/Datalist/datalist_bootstrap3_grid_layout.html.twig` (deprecated since 6.5, will be removed in 7.0)
- `@LeaptCore/Datalist/datalist_bootstrap3_tiled_layout.html.twig` (deprecated since 6.5, will be removed in 7.0)
- `@LeaptCore/Datalist/datalist_bootstrap4_grid_layout.html.twig`
- `@LeaptCore/Datalist/datalist_bootstrap4_tiled_layout.html.twig`
- `@LeaptCore/Datalist/datalist_bootstrap5_grid_layout.html.twig`
- `@LeaptCore/Datalist/datalist_bootstrap5_tiled_layout.html.twig`

And like the Paginator component, you can override it using a Twig tag:

```twig
{% datalist_theme datalist '@LeaptCore/Datalist/datalist_bootstrap5_grid_layout.html.twig' %}
```

As with form themes, your theme only has to define the blocks you want to customize: the default theme is used for the
other ones. You can also use several themes, in which case the last one takes precedence:

```twig
{% datalist_theme datalist 'base_theme.html.twig' 'my_theme.html.twig' %}
```

Use the `only` keyword if you don't want to fall back to the default theme:

```twig
{% datalist_theme datalist with ['my_theme.html.twig'] only %}
```

You can also define the themes to apply to all your data lists, in the configuration:

```yaml
# config/packages/leapt_core.yaml
leapt_core:
    datalist:
        themes:
            - '@LeaptCore/Datalist/datalist_bootstrap5_grid_layout.html.twig'
            - 'my_theme.html.twig'
```

As with Twig's `form_themes` option, the last theme takes precedence, and the default theme is always used for the
blocks your themes don't define. The themes set with the `datalist_theme` tag take precedence over the ones of the
configuration, which are all ignored if you use the `only` keyword.

Don't hesitate to create your own to adapt it to your layout/styles.

## Available Field types

Here are the Field Types provided by the bundle. Feel free to check the classes to know the available options.

You can also [create your own](data_lists/field/custom_field_type.md).

- [BooleanFieldType](data_lists/field/boolean_field.md)
- [DateTimeFieldType](data_lists/field/datetime_field.md)
- [HeadingFieldType](data_lists/field/heading_field.md)
- [ImageFieldType](data_lists/field/image_field.md)
- [LabelFieldType](data_lists/field/label_field.md)
- [TextFieldType](data_lists/field/text_field.md)
- [UrlFieldType](data_lists/field/url_field.md)

## Available Filter types

Here are the Filter Types provided by the bundle. Feel free to check the classes to know the available options.

You can also create your own.

- [BooleanFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/BooleanFilterType.php)
- [ChoiceFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/ChoiceFilterType.php)
- [EntityFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/EntityFilterType.php)
- [EnumFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/EnumFilterType.php)
- [IsNullFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/IsNullFilterType.php)
- [SearchFilterType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Filter/Type/SearchFilterType.php)

## Available Action types

There is currently one Action Type provided by the bundle: [SimpleActionType](https://github.com/leapt/core-bundle/blob/4.x/src/Datalist/Action/Type/SimpleActionType.php).
Feel free to check the class to know the available options.

You can also create your own.
