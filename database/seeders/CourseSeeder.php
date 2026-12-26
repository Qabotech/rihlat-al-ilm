<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Course;
use Illuminate\Database\Seeder;

/** The academy catalogue: three courses with bilingual level tracks, plus a bilingual book list. Teachers add copies of these. */
class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            [
                'title_en' => 'Quran Recitation', 'price' => 40, 'title_ar' => 'تلاوة القرآن الكريم',
                'description_en' => 'Correct pronunciation and fluent recitation, from the letters to full surahs.',
                'description_ar' => 'النطق الصحيح والتلاوة المتقنة، من الحروف إلى السور كاملة.',
                'levels' => [
                    ['Letters & sounds', 'الحروف والأصوات'],
                    ['Joining letters', 'وصل الحروف'],
                    ['Short surahs', 'السور القصيرة'],
                    ['Tajweed basics', 'أساسيات التجويد'],
                    ['Fluent recitation', 'التلاوة المتقنة'],
                ],
            ],
            [
                'title_en' => 'Arabic Language', 'price' => 35, 'title_ar' => 'اللغة العربية',
                'description_en' => 'Reading, writing and speaking Arabic for young learners.',
                'description_ar' => 'القراءة والكتابة والمحادثة باللغة العربية للمتعلمين الصغار.',
                'levels' => [
                    ['First words', 'الكلمات الأولى'],
                    ['Simple sentences', 'الجمل البسيطة'],
                    ['Reading stories', 'قراءة القصص'],
                    ['Writing paragraphs', 'كتابة الفقرات'],
                ],
            ],
            [
                'title_en' => 'Islamic Studies', 'price' => 30, 'title_ar' => 'الدراسات الإسلامية',
                'description_en' => 'Faith, manners and the stories of the prophets.',
                'description_ar' => 'العقيدة والآداب وقصص الأنبياء.',
                'levels' => [
                    ['Pillars of Islam', 'أركان الإسلام'],
                    ['Good manners', 'الأخلاق الحسنة'],
                    ['Stories of the prophets', 'قصص الأنبياء'],
                ],
            ],
        ];

        foreach ($courses as $c) {
            $course = Course::create([
                'title_en' => $c['title_en'], 'title_ar' => $c['title_ar'],
                'description_en' => $c['description_en'], 'description_ar' => $c['description_ar'],
                'level_min' => 1, 'level_max' => count($c['levels']), 'is_available' => true,
            ]);
            // Each level costs a little more and needs a few more sessions than the last.
            foreach ($c['levels'] as $i => [$en, $ar]) {
                $course->levels()->create([
                    'level_number' => $i + 1, 'title_en' => $en, 'title_ar' => $ar,
                    'price' => $c['price'] + 10 * $i, 'min_sessions' => 6 + 2 * $i,
                ]);
            }
        }

        [$quran, $arabic, $islamic] = Course::orderBy('id')->get()->all();

        $books = [
            [$quran, 1, true, 'Noorani Qaida', 'القاعدة النورانية', 'Sheikh Noor Muhammad Haqqani', 'الشيخ نور محمد حقاني'],
            [$quran, 3, true, 'Juz Amma for Children', 'جزء عمّ للأطفال', 'Rihlat Al-Ilm', 'رحلة العلم'],
            [$quran, 4, false, 'Tajweed Made Easy', 'التجويد الميسّر', 'Rihlat Al-Ilm', 'رحلة العلم'],
            [$arabic, 1, true, 'My First Arabic Letters', 'حروفي العربية الأولى', 'Rihlat Al-Ilm', 'رحلة العلم'],
            [$arabic, 3, false, 'Short Stories in Arabic', 'قصص قصيرة بالعربية', 'Kamil Kilani', 'كامل كيلاني'],
            [$islamic, 1, true, 'Stories of the Prophets', 'قصص الأنبياء', 'Ibn Kathir (adapted)', 'ابن كثير (مبسّط)'],
            [null, null, false, 'Manners of the Muslim Child', 'آداب الطفل المسلم', 'Rihlat Al-Ilm', 'رحلة العلم'],
        ];

        foreach ($books as [$course, $level, $required, $ten, $tar, $aen, $aar]) {
            Book::create([
                'course_id' => $course?->id, 'level' => $level, 'is_required' => $required, 'is_available' => true,
                'title_en' => $ten, 'title_ar' => $tar, 'author_en' => $aen, 'author_ar' => $aar,
            ]);
        }
    }
}
