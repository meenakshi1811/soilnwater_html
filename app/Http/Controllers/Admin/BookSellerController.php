<?php

namespace App\Http\Controllers\Admin;

/**
 * Book sellers: shops and individual sellers who list books, uniforms and
 * stationery in Edu Exchange. They have an institutes row like schools, but
 * no public profile page; their "page" is Edu Exchange filtered to their items.
 */
class BookSellerController extends InstituteController
{
    protected string $ownerRole = 'book_seller';

    protected string $adminRoutePrefix = 'admin.book-sellers';

    protected string $portalRoutePrefix = 'book-seller';

    protected string $publicRouteName = 'edu-exchange.index';

    protected string $entityLabel = 'Book Seller';

    protected string $accountLabel = 'Book Seller account';

    protected string $createAccountRole = 'book_seller';
}
