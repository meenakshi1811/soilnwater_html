<?php

namespace App\Support;

/**
 * Edu Exchange's main categories and their subcategories (from the Edu Exchange brief), shared by
 * members' listings (EduDonation) and the filters. Schools' and sellers' listings
 * (InstituteMaterial) keep their own categories, mapped onto these by fromMaterial() / toMaterial().
 */
final class EduExchangeCategories
{
    /** key => [label, icon, subcategories] */
    public const MAIN = [
        'book' => ['Books', 'fa-book', ['Textbooks', 'Reference Books', 'Story Books', 'Competitive Exam Books', 'Fiction', 'Non-fiction', 'Dictionaries']],
        'uniform' => ['School Uniforms & Dresses', 'fa-shirt', ['Shirts', 'Trousers', 'Skirts', 'Blazers', 'Sweaters', 'Sports Uniforms', 'Shoes', 'Socks']],
        'stationery' => ['Stationery', 'fa-pencil', ['Notebooks', 'Pens', 'Pencils', 'Geometry Boxes', 'Art Supplies', 'Files', 'School Bags']],
        'equipment' => ['Educational Equipment', 'fa-calculator', ['Calculators', 'Scientific Instruments', 'Projectors', 'Computers', 'Tablets', 'Printers']],
        'lab' => ['Lab & Science Kits', 'fa-flask', ['Physics Kits', 'Chemistry Kits', 'Biology Models', 'Robotics Kits', 'Science Experiment Kits']],
        'sports' => ['Sports & Fitness', 'fa-futbol', ['Sports Shoes', 'Footballs', 'Cricket Kits', 'Badminton', 'Fitness Equipment']],
        'art' => ['Art & Craft', 'fa-palette', ['Drawing Kits', 'Painting Supplies', 'Craft Materials', 'Musical Instruments']],
        'essentials' => ['School & Hostel Essentials', 'fa-bag-shopping', ['Bags', 'Water Bottles', 'Lunch Boxes', 'Furniture', 'Study Tables', 'Lamps', 'Bedding']],
        'college' => ['College Essentials', 'fa-user-graduate', ['Engineering Tools', 'Drafting Instruments', 'Lab Coats', 'Medical Equipment', 'Reference Materials']],
        'other' => ['Other Educational Items', 'fa-shapes', ['Educational Toys', 'Learning Games', 'Maps', 'Globes', 'Teaching Aids']],
    ];

    /** A school's / seller's listing category => the main category it falls under */
    private const FROM_MATERIAL = [
        'book' => 'book',
        'book_set' => 'book',
        'notebook' => 'stationery',
        'uniform' => 'uniform',
        'stationery' => 'stationery',
        'bag_shoes' => 'essentials',
        'other' => 'other',
    ];

    /** Subcategories a school's / seller's "Bags & shoes" listing answers to */
    private const BAG_SHOE_SUBCATEGORIES = ['Bags', 'School Bags', 'Shoes', 'Sports Shoes'];

    /** @return array<string, string> key => label */
    public static function options(): array
    {
        return array_map(fn (array $category) => $category[0], self::MAIN);
    }

    /** @return array<string, list<string>> key => subcategories (for the dependent dropdown) */
    public static function subcategories(): array
    {
        return array_map(fn (array $category) => $category[2], self::MAIN);
    }

    public static function exists(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::MAIN);
    }

    public static function label(?string $key): string
    {
        return self::MAIN[$key][0] ?? 'Other Educational Items';
    }

    public static function icon(?string $key): string
    {
        return self::MAIN[$key][1] ?? 'fa-box-open';
    }

    public static function fromMaterial(?string $materialCategory): string
    {
        return self::FROM_MATERIAL[$materialCategory] ?? 'other';
    }

    /**
     * The schools' / sellers' listing categories that match a main category (and subcategory),
     * for filtering both kinds of listing together. Empty: none of theirs match.
     *
     * @return list<string>
     */
    public static function toMaterial(string $key, string $subcategory = ''): array
    {
        if ($subcategory !== '') {
            // (they have no subcategories: only "Bags & shoes" answers to one)
            return in_array($subcategory, self::BAG_SHOE_SUBCATEGORIES, true) ? ['bag_shoes'] : [];
        }

        return array_keys(array_filter(self::FROM_MATERIAL, fn (string $main) => $main === $key));
    }
}
