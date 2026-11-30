<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['HSC ICT Guide (Class 11-12)', 'Sabbir Hossain', 'Shikhor Prokashoni', 'bn', 'Edition 2026', 320, 480, 380, 40, 'Complete HSC ICT guide with chapter notes, board MCQs and creative questions.'],
            ['SSC General Math Practice Book', 'Rafiq Ahmed', 'Shikhor Prokashoni', 'bn', '5th Edition', 280, 420, null, 55, 'Class 9-10 General Math with solved examples and exercise solutions.'],
            ['Higher Math 1st Paper Solution', 'Dr. Mahmud Hasan', 'Tamralipi', 'bn', '3rd Edition', 410, 650, 540, 25, 'Step-by-step solutions to every HSC Higher Math 1st paper problem.'],
            ['English Grammar & Composition', 'Farhana Akter', 'Oxford Bangla', 'en', 'Revised 2025', 360, 520, 450, 60, 'Grammar, writing and comprehension for SSC and HSC students.'],
            ['Physics Concept Builder', 'Arif Chowdhury', 'Ananda Publishers', 'bn', '2nd Edition', 300, 450, 399, 30, 'Concept-first physics with illustrated explanations and numericals.'],
            ['Admission Test Question Bank', 'Shikhor Team', 'Shikhor Prokashoni', 'bn', '2026', 540, 700, 600, 80, 'Ten years of university admission questions with answers.'],
        ];

        foreach ($books as $i => [$name, $author, $publisher, $lang, $edition, $pages, $price, $offer, $stock, $desc]) {
            $slug = \Illuminate\Support\Str::slug($name);
            $book = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'type' => 'book',
                    'name' => $name,
                    'author' => $author,
                    'publisher' => $publisher,
                    'isbn' => '978-984-'.str_pad((string) (1000 + $i * 37), 5, '0', STR_PAD_LEFT).'-'.($i + 1),
                    'language' => $lang,
                    'edition' => $edition,
                    'pages' => $pages,
                    'price' => $price,
                    'offer_price' => $offer,
                    'stock' => $stock,
                    'status' => 'active',
                    'short_description' => $desc,
                    'description' => $desc."\n\nPrinted on quality paper with clear diagrams. Delivered across Bangladesh.",
                ]
            );

            // Always regenerate: older seeds pointed at files that do not exist.
            $book->images()->delete();
            ProductImage::create(['product_id' => $book->id, 'url' => $this->makeCover($slug, $name, $author, $i), 'is_featured' => true]);
        }
    }

    /** Draws a simple SVG book cover into public/images/books and returns its path. */
    private function makeCover(string $slug, string $title, string $author, int $i): string
    {
        $palette = [['#e6dcff', '#6246ea'], ['#cdeccd', '#1f7a3d'], ['#bfe3ff', '#1d5fa8'], ['#ffd1d9', '#b3263f'], ['#ffe9b3', '#a86a00'], ['#fbf5e8', '#1a1a1a']];
        [$bg, $accent] = $palette[$i % count($palette)];
        $lines = array_slice(explode("
", wordwrap($title, 16, "
", true)), 0, 4);

        $text = '';
        foreach ($lines as $n => $line) {
            $text .= '<text x="40" y="'.(200 + $n * 46).'" font-family="Arial, sans-serif" font-size="36" font-weight="800" fill="#1a1a1a">'.htmlspecialchars($line, ENT_XML1).'</text>';
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 533">'
            .'<rect width="400" height="533" fill="'.$bg.'"/>'
            .'<rect x="0" y="0" width="22" height="533" fill="'.$accent.'"/>'
            .'<rect x="40" y="48" width="120" height="14" rx="7" fill="'.$accent.'"/>'
            .'<text x="40" y="108" font-family="Arial, sans-serif" font-size="18" font-weight="700" fill="'.$accent.'">SHIKHOR PROKASHONI</text>'
            .$text
            .'<circle cx="320" cy="440" r="46" fill="'.$accent.'" opacity="0.9"/>'
            .'<text x="40" y="488" font-family="Arial, sans-serif" font-size="22" font-weight="700" fill="#1a1a1a">'.htmlspecialchars($author, ENT_XML1).'</text>'
            .'<rect x="2" y="2" width="396" height="529" fill="none" stroke="#1a1a1a" stroke-width="4"/>'
            .'</svg>';

        $dir = public_path('images/books');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir.'/'.$slug.'.svg', $svg);

        return 'images/books/'.$slug.'.svg';
    }
}
