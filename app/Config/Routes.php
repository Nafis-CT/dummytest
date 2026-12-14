<?php

use CodeIgniter\Router\RouteCollection;

// Middleware Login
$this->auth = ['filter' => 'auth'];
$this->noauth = ['filter' => 'noauth'];

/**
 * @var RouteCollection $routes
 */
$routes->add('/', 'User::viewLogin', $this->auth);


// Login
$routes->group('login', function ($routes) {
    $routes->add('', 'User::viewLogin', $this->auth);
    $routes->add('auth', 'User::loginAuth', $this->auth);
});
// Routes Master User
$routes->group('user', function ($routes) {
    $routes->add('', 'User::index', $this->noauth);
    $routes->add('table', 'User::datatable', $this->noauth);
    $routes->add('add', 'User::addData', $this->noauth);
    $routes->add('form', 'User::forms', $this->noauth);
    $routes->add('form/(:any)', 'User::forms/$1', $this->noauth);
    $routes->add('update', 'User::updateData', $this->noauth);
    $routes->add('delete', 'User::deleteData', $this->noauth);
    $routes->add('printpdf', 'User::printPDF', $this->noauth);
});

//document ROUTES
$routes->group('document', function ($routes) {
    $routes->add('', 'document::index', $this->noauth);
    $routes->add('table', 'document::datatable', $this->noauth);
    $routes->add('add', 'document::addData', $this->noauth);
    $routes->add('form', 'document::forms', $this->noauth);
    $routes->add('form/(:any)', 'document::forms/$1', $this->noauth);
    $routes->add('update', 'document::updateData', $this->noauth);
    $routes->add('delete', 'document::deleteData', $this->noauth);
    $routes->add('formImport', 'document::formImport', $this->noauth);
    $routes->add('importExcel', 'document::importExcel', $this->noauth);
});


$routes->group('customer', function ($routes) {
    $routes->add('', 'Customer::index', $this->noauth);
    $routes->add('table', 'Customer::datatable', $this->noauth);
    $routes->add('add', 'Customer::addData', $this->noauth);
    $routes->add('form', 'Customer::forms', $this->noauth); // Form tanpa parameter
    $routes->add('form/(:num)', 'Customer::forms/$1', $this->noauth); // Form dengan parameter
    $routes->add('formAlamat/(:num)', 'Customer::formAlamat/$1', $this->noauth); //alamat
    $routes->add('update', 'Customer::updateData', $this->noauth);
    $routes->add('updateAlamat', 'Customer::updateAlamat', $this->noauth); //upd alamat
    $routes->add('exportexcel', 'Customer::exportExcel', $this->noauth);
    $routes->add('printpdf', 'Customer::printPDF', $this->noauth);
    $routes->add('delete', 'Customer::deleteData', $this->noauth);
    $routes->add('formImport', 'Customer::formImport', $this->noauth);
    $routes->add('importExcel', 'Customer::importExcel', $this->noauth);
});
// Routes Master Category
$routes->group('category', function ($routes) {
    $routes->add('', 'Category::index', $this->noauth);
    $routes->add('table', 'Category::datatable', $this->noauth);
    $routes->add('add', 'Category::addData', $this->noauth);
    $routes->add('form', 'Category::forms', $this->noauth);
    $routes->add('form/(:any)', 'Category::forms/$1', $this->noauth);
    $routes->add('update', 'Category::updateData', $this->noauth);
    $routes->add('delete', 'Category::deleteData', $this->noauth);
    $routes->add('export', 'Category::export', $this->noauth);
    $routes->add('exportPdf', 'Category::exportPdf', $this->noauth);
    $routes->add('formImport', 'Category::formImport', $this->noauth);
    $routes->add('importExcel', 'Category::importExcel', $this->noauth);
});


// Routes Master Supplier
$routes->group('supplier', function ($routes) {
    $routes->add('/', 'Supplier::index', $this->noauth);
    $routes->add('table', 'Supplier::dataTable', $this->noauth);
    $routes->add('forms', 'Supplier::forms', $this->noauth);
    $routes->add('form/(:any)', 'Supplier::forms/$1', $this->noauth);
    $routes->add('add', 'Supplier::add', $this->noauth);
    $routes->add('update', 'Supplier::update', $this->noauth);
    $routes->add('export', 'Supplier::exportexcel', $this->noauth);
    $routes->add('delete', 'Supplier::delete', $this->noauth);
    $routes->add('pdf', 'Supplier::Fpdf', $this->noauth);
    $routes->add('pdf/(:any)', 'Supplier::Fpdf/$1', $this->noauth);
    $routes->add('formImport', 'Supplier::formImport', $this->noauth);
    $routes->add('importExcel', 'Supplier::importExcel', $this->noauth);
});

// Routes Master Project
$routes->group('project', function ($routes) {
    $routes->add('', 'Project::index', $this->noauth);
    $routes->add('table', 'Project::datatable', $this->noauth);
    $routes->add('add', 'Project::addData', $this->noauth);
    $routes->add('form', 'Project::forms', $this->noauth);
    $routes->add('form/(:any)', 'Project::forms/$1', $this->noauth);
    $routes->add('update', 'Project::updateData', $this->noauth);
    $routes->add('delete', 'Project::deleteData', $this->noauth);
    $routes->add('export', 'Project::exportexcel');
    $routes->get('generatePdf', 'Project::generatePdf');
    $routes->get('generatePdf/(:any)', 'Project::generatePdf/$1', $this->noauth);
    $routes->add('formImport', 'Project::formImport', $this->noauth);
    $routes->add('importExcel', 'Project::importExcel', $this->noauth);
});
// Routes Master Product
$routes->group('product', function ($routes) {
    $routes->add('', 'Product::index', $this->noauth);
    $routes->add('table', 'Product::datatable', $this->noauth);
    $routes->get('image/(:segment)', 'Product::image/$1', $this->noauth);
    $routes->add('add', 'Product::addData', $this->noauth);
    $routes->add('form', 'Product::forms', $this->noauth);
    $routes->add('form/(:any)', 'Product::forms/$1', $this->noauth);
    $routes->add('update', 'Product::updateData', $this->noauth);
    $routes->add('export', 'Product::exportexcel', $this->noauth);
    $routes->add('pdf', 'Product::Fpdf', $this->noauth);
    $routes->add('delete', 'Product::deleteData', $this->noauth);
    $routes->add('formImport', 'Product::formImport', $this->noauth);
    $routes->add('importExcel', 'Product::importExcel', $this->noauth);
});

$routes->group('purchase-request', function ($routes) {
    $routes->add('', 'PurchaseRequest::index', $this->noauth);
    $routes->add('datatable', 'PurchaseRequest::datatable', $this->noauth);
    $routes->add('form', 'PurchaseRequest::form', $this->noauth);
    $routes->add('form/(:any)', 'PurchaseRequest::form/$1', $this->noauth);
    $routes->add('add', 'PurchaseRequest::add', $this->noauth);
    $routes->add('update', 'PurchaseRequest::update', $this->noauth);
    $routes->add('delete', 'PurchaseRequest::delete', $this->noauth);
    $routes->add('store', 'PurchaseRequest::store', $this->noauth);
    $routes->add('search-supplier', 'PurchaseRequest::searchSupplier', $this->noauth);
    $routes->add('search-product', 'PurchaseRequest::searchProduct', $this->noauth);
    $routes->add('search-uom', 'PurchaseRequest::searchUom', $this->noauth);
    $routes->add('adddetail', 'PurchaseRequest::addDetail');
    $routes->add('updatedetail', 'PurchaseRequest::updateDetail');
    $routes->add('deletedetail', 'PurchaseRequest::deleteDetail');
    $routes->add('getdetailsajax', 'PurchaseRequest::getDetailsAjax');
    // Quick fix alias: map /purchase-request/table to datatable
    $routes->add('table', 'PurchaseRequest::datatable', $this->noauth);
});




// -------------------------------------------------------->
// Log Out
$routes->add('logout', 'User::logOut');

//Export to excel routes
$routes->get('Document/export', 'Document::export');
$routes->get('Document/exportpdf', 'Document::exportpdf');
