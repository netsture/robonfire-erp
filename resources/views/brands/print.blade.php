@include('partials.group_print_report', [
    'reportTitle' => 'Brands Report',
    'reportSubtitle' => 'Product Brands & Manufacturers Directory Report',
    'pluralLabel' => 'Brands',
    'tableHeading' => 'Registered Brands List',
    'nameColumnLabel' => 'Brand Name',
    'emptyText' => 'No brands found.',
    'items' => $brands,
    'totalCount' => $totalBrands,
    'withProductsCount' => $withProductsCount,
    'totalProductsCount' => $totalProductsCount,
])
