<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\UserStats;

/** Holidays on a calendar. Holidays and the weekly off are not counted as absences in progress reports. */
class Holidays extends BaseController
{
    public function index()
    {
        $m    = UserStats::month($this->request->getGet('month'));
        $year = (int) substr($m['key'], 0, 4);
        $db   = db_connect();

        return view('admin/holidays/index', [
            'title' => 'Holidays', 'm' => $m,
            'month' => UserStats::holidays($m['from'], $m['to']),
            'upcoming' => $db->table('holidays')->where('holiday_date >=', date('Y-m-d'))->where('holiday_date <=', ($year + 1) . '-12-31')->orderBy('holiday_date')->limit(40)->get()->getResultArray(),
            'weekly_off' => (string) setting_val('weekly_off', 'Sun'),
        ]);
    }

    /** FullCalendar feed: holidays between ?start and ?end. */
    public function events()
    {
        $from = substr((string) $this->request->getGet('start'), 0, 10);
        $to   = substr((string) $this->request->getGet('end'), 0, 10);
        $out  = [];
        foreach (db_connect()->table('holidays')->where('holiday_date >=', $from ?: '1970-01-01')->where('holiday_date <=', $to ?: '2100-01-01')->get()->getResultArray() as $h) {
            $out[] = ['id' => (int) $h['id'], 'title' => $h['title'], 'start' => $h['holiday_date'], 'allDay' => true, 'color' => '#f59e0b', 'textColor' => '#3b2a00'];
        }

        return $this->response->setJSON($out);
    }

    /** Add one day or a range (from..to, max 60 days). Existing days get their title updated. */
    public function save()
    {
        $p = $this->request->getPost();
        if (! $this->validateData($p, ['date' => 'required|valid_date[Y-m-d]', 'to' => 'permit_empty|valid_date[Y-m-d]', 'title' => 'required|max_length[150]'], ['title' => ['required' => 'Give the holiday a name.']])) {
            return redirect()->back()->with('errors', array_values($this->validator->getErrors()));
        }
        $from = $p['date'];
        $to   = ($p['to'] ?? '') !== '' ? $p['to'] : $from;
        if ($to < $from) {
            return redirect()->back()->with('error', 'The end date is before the start date.');
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 60) {
            return redirect()->back()->with('error', 'A holiday range can be 60 days at most.');
        }
        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $n = 0;
        for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
            $d = date('Y-m-d', $t);
            $row = $db->table('holidays')->where('holiday_date', $d)->get()->getRowArray();
            if ($row) {
                $db->table('holidays')->where('id', $row['id'])->update(['title' => trim($p['title'])]);
            } else {
                $db->table('holidays')->insert(['holiday_date' => $d, 'title' => trim($p['title']), 'created_at' => $now]);
            }
            $n++;
        }
        audit('holiday', 0, 'saved', trim($p['title']) . ' ' . $from . ($to !== $from ? ' to ' . $to : ''));

        return redirect()->back()->with('success', $n . ' day(s) marked as holiday: ' . trim($p['title']) . '.');
    }

    public function delete(int $id)
    {
        db_connect()->table('holidays')->where('id', $id)->delete();
        audit('holiday', $id, 'deleted');

        return redirect()->back()->with('success', 'Holiday removed.');
    }
}
