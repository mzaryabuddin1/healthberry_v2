<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\DoctorMerge as Merger;

/** Super Admin: remove duplicate doctors (spelling mistakes by field users) by merging them into one record. */
class DoctorMerge extends BaseController
{
    public function index()
    {
        $db  = db_connect();
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $this->request->getGet('ids'))))));

        $selected = [];
        if ($ids) {
            $selected = $db->table('doctors')->whereIn('id', $ids)->where('merged_into', null)->orderBy('id')->get()->getResultArray();
            if (count($selected) < 2) {
                return redirect()->to('/admin/doctors/merge')->with('error', 'Select at least two doctors to merge.');
            }
        }

        return view('admin/parties/merge', [
            'title'    => 'Merge doctors',
            'selected' => $selected,
            'usage'    => $selected ? Merger::usage(array_column($selected, 'id')) : [],
            'products' => $selected ? $this->productNames(array_column($selected, 'id')) : [],
            'groups'   => $selected ? [] : Merger::suggestions(),
            'all'      => $selected ? [] : $db->table('doctors')->select('id, name, area, city, contact, status')->where('merged_into', null)->orderBy('name')->limit(3000)->get()->getResultArray(),
        ]);
    }

    private function productNames(array $doctorIds): array
    {
        $out = [];
        foreach (db_connect()->table('doctor_products dp')->select('dp.doctor_id, p.name')->join('products p', 'p.id = dp.product_id')->whereIn('dp.doctor_id', $doctorIds)->orderBy('p.name')->get()->getResultArray() as $r) {
            $out[(int) $r['doctor_id']][] = $r['name'];
        }

        return $out;
    }

    public function save()
    {
        $p = $this->request->getPost();
        [$ok, $msg] = Merger::merge((int) ($p['keep'] ?? 0), (array) ($p['merge'] ?? []));

        return $ok ? redirect()->to('/admin/doctors/merge')->with('success', $msg) : redirect()->back()->with('error', $msg);
    }
}
