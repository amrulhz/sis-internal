# -*- coding: utf-8 -*-
from odoo import api, fields, models, _


class SisMdKeterangan(models.Model):
    _name = 'sis.md.keterangan'
    _inherit = ['mail.thread']
    _description = 'Keterangan Peserta Kegiatan'

    name = fields.Char('Keterangan', required=True)
    active = fields.Boolean('Aktif', default=True)


class SisMdAssessmentQuestion(models.Model):
    _name = 'sis.md.assessment_question'
    _inherit = ['mail.thread']
    _description = 'Assessment Question'

    code = fields.Char('Kode Pertanyaan', required=True)
    sequence = fields.Integer('Sequence')
    category = fields.Selection(
        [('feedback', 'Feedback'), ('other', 'Lainnya')],
        string='Kategori Pertanyaan',
        required=True,
    )
    type = fields.Selection(
        [('radio', 'Radio'), ('text', 'Text'), ('checkbox', 'Checkbox')],
        string='Tipe Pertanyaan',
        required=True,
    )
    active = fields.Boolean('Aktif', default=True)
    name = fields.Text('Pertanyaan', required=True)


class SisMdEbookCompat(models.Model):
    _inherit = 'sis.md.ebook'

    url = fields.Char('Url')


class SisKontakJabatanCompat(models.Model):
    _name = 'sis.kontak.jabatan'
    _inherit = ['mail.thread']
    _description = 'Jabatan'

    code = fields.Char('Kode Jabatan', required=True)
    name = fields.Char('Nama Jabatan', required=True)
    active = fields.Boolean('Aktif', default=True)


class SisBsSkemaUjiCompat(models.Model):
    _inherit = 'sis.bs.skema_uji'

    min_pertanyaan = fields.Integer('Min. Pertanyaan')


class SisKegiatanCompat(models.Model):
    _inherit = 'sis.kegiatan'

    hasil_uji_dpt_count = fields.Integer(
        '# Hasil Uji DPT',
        compute='_compute_drift_counts',
        store=False,
    )
    hasil_uji_final_count = fields.Integer(
        '# Hasil Uji Final',
        compute='_compute_drift_counts',
        store=False,
    )
    peserta_belum_ditagihkan_count = fields.Integer(
        '# Belum Ditagihkan',
        compute='_compute_drift_counts',
        store=False,
    )

    @api.multi
    def _compute_drift_counts(self):
        HasilUji = self.env['sis.test.hasil_uji']
        Peserta = self.env['sis.kegiatan.peserta']
        for rec in self:
            rec.hasil_uji_dpt_count = HasilUji.search_count([
                ('kegiatan', '=', rec.id),
                ('is_dpt', '=', True),
            ])
            rec.hasil_uji_final_count = HasilUji.search_count([
                ('kegiatan', '=', rec.id),
                ('is_dpt', '=', False),
            ])
            rec.peserta_belum_ditagihkan_count = Peserta.search_count([
                ('kegiatan', '=', rec.id),
                ('ditagihkan', '=', False),
            ])

    @api.multi
    def peserta_belum_ditagihkan_view(self):
        self.ensure_one()
        return {
            'name': _('Peserta Belum Ditagihkan'),
            'domain': [('kegiatan', '=', self.id), ('ditagihkan', '=', False)],
            'res_model': 'sis.kegiatan.peserta',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'limit': 80,
            'context': "{'default_kegiatan': %s}" % self.id,
        }

    @api.multi
    def hasil_uji_dpt_view(self):
        self.ensure_one()
        return {
            'name': _('Hasil Uji DPT'),
            'domain': [('kegiatan', '=', self.id), ('is_dpt', '=', True)],
            'res_model': 'sis.test.hasil_uji',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'limit': 80,
            'context': "{'default_kegiatan': %s, 'default_is_dpt': True}" % self.id,
        }

    @api.multi
    def hasil_uji_final_view(self):
        self.ensure_one()
        return {
            'name': _('Hasil Uji Final'),
            'domain': [('kegiatan', '=', self.id), ('is_dpt', '=', False)],
            'res_model': 'sis.test.hasil_uji',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'limit': 80,
            'context': "{'default_kegiatan': %s, 'default_is_dpt': False}" % self.id,
        }


class SisKegiatanSesiCompat(models.Model):
    _inherit = 'sis.kegiatan.sesi'

    expert = fields.Many2one('sis.kontak.partner', 'Tenaga Ahli')
    meet_url = fields.Text('Url Meeting')
    meet_description = fields.Text('Deskripsi Meeting')


class SisKegiatanPesertaCompat(models.Model):
    _inherit = 'sis.kegiatan.peserta'

    ditagihkan = fields.Boolean('Ditagihkan')
    is_finance = fields.Boolean(
        'Is Finance',
        compute='_compute_drift_peserta',
        store=False,
    )
    keterangan = fields.Many2one('sis.md.keterangan', 'Keterangan')
    metode_dpt = fields.Selection(
        [
            ('E-Asesmen (Portofolio)', 'E-Asesmen (Portofolio)'),
            ('Tertulis', 'Tertulis'),
            ('Metode DPT', 'Metode DPT'),
        ],
        string='Metode DPT',
    )
    tgl_kegiatan = fields.Date(
        'Tanggal',
        compute='_compute_drift_peserta',
        store=False,
    )

    @api.multi
    def _compute_drift_peserta(self):
        user = self.env.user
        is_fin = (
            user.has_group('sis_master_data.group_lead_finance')
            or user.has_group('sis_master_data.group_staff_finance')
            or user.has_group('sis_master_data.group_superadmin')
        )
        for rec in self:
            rec.is_finance = is_fin
            rec.tgl_kegiatan = rec.kegiatan.tanggal_uji if rec.kegiatan and 'tanggal_uji' in rec.kegiatan._fields else False


class SisKegiatanWizardCompat(models.TransientModel):
    _inherit = 'sis.kegiatan.wizard'

    keterangan = fields.Many2one('sis.md.keterangan', 'Keterangan')


class SisKegiatanHasilUjiWizardCompat(models.TransientModel):
    _inherit = 'sis.kegiatan.hasil_uji.wizard'

    @api.multi
    def _send_report(self):
        return self.check_report()


class SisKegiatanHasilUjiPicWizardCompat(models.TransientModel):
    _inherit = 'sis.kegiatan.hasil_uji_pic.wizard'

    pic = fields.Many2one('sis.kontak.pic_institusi', 'Penanggung Jawab')

    @api.multi
    def send_report(self):
        return self.check_report()


class SisTestHasilUjiCompat(models.Model):
    _inherit = 'sis.test.hasil_uji'

    is_dpt = fields.Boolean('DPT')

    @api.multi
    def print_hasil_soal_uji(self):
        return self.env['report'].get_action(self, 'sis_test.report_hasil_soal_uji')

    @api.multi
    def get_lembar_jawaban_pg_identity(self):
        self.ensure_one()
        return {
            'judul': self.skema_sertifikasi.name or '' if self.skema_sertifikasi else '',
            'nomor': self.skema_sertifikasi.no_schema or '' if self.skema_sertifikasi else '',
            'asesi': self.nama_peserta_uji or (self.peserta_uji.name if self.peserta_uji else ''),
            'tanggal': self.kegiatan.tanggal_uji or '' if self.kegiatan else '',
        }

    @api.multi
    def get_hasil_soal_uji_breakdown(self):
        self.ensure_one()
        grouped = {}
        for jwb in self.hasil_uji_jawaban:
            unit = jwb.soal.unit_kompetensi if jwb.soal and 'unit_kompetensi' in jwb.soal._fields else False
            code = (unit.code or '-') if unit else '-'
            title = (unit.title or 'Lainnya') if unit else 'Lainnya'
            key = (code, title)
            if key not in grouped:
                grouped[key] = {
                    'code': code,
                    'title': title,
                    'total': 0,
                    'benar': 0,
                    'salah': 0,
                    'tidak_terjawab': 0,
                }
            entry = grouped[key]
            entry['total'] += 1
            if not jwb.jawaban:
                entry['tidak_terjawab'] += 1
            elif jwb.correct:
                entry['benar'] += 1
            else:
                entry['salah'] += 1
        return [grouped[k] for k in sorted(grouped.keys())]


class SisTestHasilUjiJawabanCompat(models.Model):
    _inherit = 'sis.test.hasil_uji_jawaban'

    unit_kompetensi = fields.Many2one(
        'sis.md.unit_kompetensi',
        related='soal.unit_kompetensi',
        string='Unit Kompetensi',
        store=False,
    )


class SisInvoiceCompat(models.Model):
    _inherit = 'sis.invoice'

    limit = fields.Monetary('Limit', currency_field='currency_id')
    dpp = fields.Monetary(
        'DPP',
        currency_field='currency_id',
        compute='_compute_dpp',
        store=False,
    )

    @api.multi
    def _compute_dpp(self):
        for rec in self:
            rec.dpp = rec.dasar_pengenaan_pajak if 'dasar_pengenaan_pajak' in rec._fields else 0.0

    @api.multi
    def action_recompute_totals(self):
        for rec in self:
            for meth in (
                '_get_dasar_pengenaan_pajak',
                '_get_total_pajak',
                '_get_total_setelah_pajak',
                '_get_total_nominal_diterima',
            ):
                if hasattr(rec, meth):
                    getattr(rec, meth)()
        return True


class SisInvoiceConfigCompat(models.Model):
    _inherit = 'sis.invoice.config'

    limit = fields.Monetary('Limit', currency_field='currency_id')
