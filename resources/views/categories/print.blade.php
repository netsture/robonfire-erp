@include('partials.group_print_report', [
    'reportTitle' => 'Categories Report',
    'reportSubtitle' => 'Product Categories Directory Report',
    'pluralLabel' => 'Categories',
    'tableHeading' => 'Registered Categories List',
    'nameColumnLabel' => 'Category Name',
    'emptyText' => 'No categories found.',
    'items' => $categories,
    'totalCount' => $totalCategories,
    'withProductsCount' => $withProductsCount,
    'totalProductsCount' => $totalProductsCount,
])
