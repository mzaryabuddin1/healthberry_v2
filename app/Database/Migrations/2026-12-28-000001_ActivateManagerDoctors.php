<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Doctors added by a manager no longer wait for Super Admin approval. */
class ActivateManagerDoctors extends Migration
{
    public function up()
    {
        $this->db->query(
            "UPDATE doctors d
             INNER JOIN users u ON u.id = d.requested_by
             SET d.status = 'active', d.approved_by = d.requested_by, d.manager_by = d.requested_by, d.updated_at = NOW()
             WHERE d.status = 'super_admin_review' AND u.role = 'manager'"
        );
    }

    public function down()
    {
        // The previous review status cannot be restored reliably.
    }
}
