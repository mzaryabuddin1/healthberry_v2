<?php

namespace App\Libraries;

/** Cities of Pakistan grouped by province / territory (imported into the `cities` table by migration). */
class PkCities
{
    public const DATA = [
        'Punjab' => [
            'Lahore', 'Faisalabad', 'Rawalpindi', 'Gujranwala', 'Multan', 'Sialkot', 'Bahawalpur', 'Sargodha', 'Sheikhupura', 'Jhang',
            'Gujrat', 'Kasur', 'Rahim Yar Khan', 'Sahiwal', 'Okara', 'Wah Cantonment', 'Dera Ghazi Khan', 'Mianwali', 'Kamoke', 'Burewala',
            'Jhelum', 'Sadiqabad', 'Khanewal', 'Hafizabad', 'Muzaffargarh', 'Khanpur', 'Chiniot', 'Mandi Bahauddin', 'Attock',
            'Vehari', 'Daska', 'Gojra', 'Muridke', 'Bahawalnagar', 'Samundri', 'Pakpattan', 'Chishtian', 'Jaranwala', 'Hasilpur',
            'Arifwala', 'Kamalia', 'Layyah', 'Lodhran', 'Narowal', 'Toba Tek Singh', 'Ahmedpur East', 'Kot Addu', 'Wazirabad',
            'Pattoki', 'Taxila', 'Chakwal', 'Bhakkar', 'Khushab', 'Haroonabad', 'Dina', 'Jauharabad', 'Sambrial', 'Shakargarh',
            'Gujar Khan', 'Murree', 'Fateh Jang', 'Pind Dadan Khan', 'Rajanpur', 'Mailsi', 'Kabirwala', 'Tandlianwala', 'Ferozewala', 'Shahkot',
            'Nankana Sahib', 'Phalia', 'Bhalwal', 'Sillanwali', 'Talagang', 'Kharian', 'Lalamusa', 'Raiwind',
        ],
        'Sindh' => [
            'Karachi', 'Hyderabad', 'Sukkur', 'Larkana', 'Nawabshah', 'Mirpur Khas', 'Jacobabad', 'Shikarpur', 'Khairpur', 'Dadu',
            'Thatta', 'Badin', 'Tando Allahyar', 'Tando Muhammad Khan', 'Tando Adam', 'Umerkot', 'Sanghar', 'Ghotki', 'Kandhkot', 'Kotri',
            'Jamshoro', 'Matiari', 'Hala', 'Moro', 'Mehar', 'Johi', 'Digri', 'Shahdadkot', 'Kashmore', 'Sehwan',
            'Naushahro Feroze', 'Gambat', 'Rohri', 'Pano Aqil', 'Daharki', 'Mithi', 'Kunri', 'Jati', 'Sujawal', 'Ratodero',
        ],
        'Khyber Pakhtunkhwa' => [
            'Peshawar', 'Mardan', 'Mingora', 'Kohat', 'Abbottabad', 'Dera Ismail Khan', 'Nowshera', 'Swabi', 'Mansehra', 'Charsadda',
            'Bannu', 'Haripur', 'Chitral', 'Timergara', 'Hangu', 'Karak', 'Lakki Marwat', 'Battagram', 'Tank', 'Parachinar',
            'Batkhela', 'Dargai', 'Havelian', 'Kabal', 'Matta', 'Shabqadar', 'Tangi', 'Thall', 'Bannu Cantonment', 'Risalpur',
            'Buner', 'Besham', 'Daggar', 'Alpuri', 'Khar', 'Miranshah', 'Landi Kotal', 'Jamrud', 'Kulachi', 'Pabbi',
        ],
        'Balochistan' => [
            'Quetta', 'Turbat', 'Khuzdar', 'Chaman', 'Gwadar', 'Hub', 'Sibi', 'Zhob', 'Dera Murad Jamali', 'Dera Allahyar',
            'Usta Muhammad', 'Loralai', 'Pasni', 'Kharan', 'Mastung', 'Nushki', 'Kalat', 'Panjgur', 'Bela', 'Kohlu',
            'Qila Saifullah', 'Ziarat', 'Harnai', 'Jhal Magsi', 'Awaran', 'Lasbela', 'Dalbandin', 'Washuk', 'Barkhan', 'Musakhel',
        ],
        'Islamabad Capital Territory' => [
            'Islamabad', 'Tarnol', 'Bhara Kahu', 'Golra Sharif', 'Sihala',
        ],
        'Azad Jammu & Kashmir' => [
            'Muzaffarabad', 'Mirpur', 'Kotli', 'Bhimber', 'Rawalakot', 'Bagh', 'Dadyal', 'Pallandri', 'Neelum', 'Hattian Bala',
        ],
        'Gilgit-Baltistan' => [
            'Gilgit', 'Skardu', 'Hunza', 'Chilas', 'Ghanche', 'Astore', 'Ghizer', 'Khaplu', 'Nagar', 'Diamer',
        ],
    ];
}
