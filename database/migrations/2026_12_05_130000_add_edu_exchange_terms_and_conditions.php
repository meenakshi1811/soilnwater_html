<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Starting (placeholder) Edu Exchange terms, shown at /terms-and-condition/edu_exchange and linked
 * from Post a Listing and the donation form. Edit them in Admin → Terms & Conditions. Added only
 * when there are none yet, so terms an admin wrote are never replaced.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('terms_and_conditions')->where('module_key', 'edu_exchange')->exists()) {
            return;
        }

        DB::table('terms_and_conditions')->insert([
            'module_key' => 'edu_exchange',
            'module_name' => 'Edu Exchange',
            'content' => $this->content(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // (only the placeholder: terms an admin has edited are kept)
        DB::table('terms_and_conditions')
            ->where('module_key', 'edu_exchange')
            ->where('content', $this->content())
            ->delete();
    }

    private function content(): string
    {
        return <<<'HTML'
<p><strong>Sample terms (placeholder).</strong> These are sample terms for Edu Exchange. Replace them with your final terms in Admin → Terms &amp; Conditions.</p>
<h3>1. About Edu Exchange</h3>
<p>Edu Exchange lets students, parents, teachers, schools, colleges and institutes sell, donate, exchange or request educational items such as books, uniforms and stationery. SoilnWater only connects the person listing an item with the people interested in it.</p>
<h3>2. Who can list</h3>
<ul>
<li>You must own the item, or be allowed to sell, donate or exchange it.</li>
<li>All details, prices and photos must be true and of the actual item.</li>
<li>Only educational and student-related items may be listed.</li>
</ul>
<h3>3. Items that are not allowed</h3>
<ul>
<li>Counterfeit, pirated or photocopied books, and unsafe or damaged items.</li>
<li>Anything illegal, offensive or unrelated to education.</li>
</ul>
<h3>4. Review, display and removal</h3>
<ul>
<li>Every listing is reviewed by SoilnWater before it is shown, and may be declined or removed at any time.</li>
<li>A listing is shown for 30 days after approval and can then be renewed.</li>
<li>Listings marked Reserved or Sold / Given Away are no longer shown.</li>
</ul>
<h3>5. Payment, collection and donations</h3>
<ul>
<li>Buyers and sellers deal directly with each other. SoilnWater does not take part in payments, delivery or collection and is not responsible for them.</li>
<li>Donated items must be given free of charge and used for educational purposes only.</li>
</ul>
<h3>6. Contact details and safety</h3>
<ul>
<li>Your contact details are shared only in the way you choose (platform enquiry and/or phone).</li>
<li>Meet in safe, public places, check items before paying, and never pay in advance to someone you do not know.</li>
</ul>
<h3>7. Changes</h3>
<p>SoilnWater may update these terms. Continuing to use Edu Exchange after a change means you accept the updated terms.</p>
HTML;
    }
};
