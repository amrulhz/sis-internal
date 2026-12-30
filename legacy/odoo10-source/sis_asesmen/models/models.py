# -*- coding: utf-8 -*-

from odoo import models, fields, api, exceptions, _
from datetime import datetime, date, timedelta, time

class Asesmen(models.Model):
    _name = 'sis.asesmen'
    _inherit = 'mail.thread'
    _description = 'Asesmen'
    _order = "id desc"

    name = fields.Char(string="Nama", compute="_get_name", track_visibility='onchange')
    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesi')]")
    nama_peserta = fields.Char(string="Nama Peserta", readonly=True, store=True, compute="_get_detail_peserta", track_visibility='onchange')
    asesor_1 = fields.Many2one('sis.kontak.partner', string="Asesor", track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor_1 = fields.Char(string="Nama Asesor", readonly=True, store=True, compute="_get_asesor_f_name", track_visibility='onchange')
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", readonly=True, store=True, compute="_get_detail_peserta")
    pic_institusi = fields.Many2one('sis.kontak.pic_institusi', string="PIC", track_visibility='onchange')
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", ondelete='restrict', track_visibility='onchange')
    kegiatan_sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", ondelete='restrict', track_visibility='onchange')
    kegiatan_skema = fields.Many2one('sis.kegiatan.skema_sertifikasi', string="Skema Kegiatan", ondelete='restrict', track_visibility='onchange')
    kegiatan_peserta = fields.Many2one('sis.kegiatan.peserta', string="Peserta Kegiatan", track_visibility='onchange')
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", track_visibility='onchange')
    nomor_skema = fields.Char(string="Nomor Skema", readonly=True, store=True, compute="_get_nomor_skema", track_visibility='onchange')
    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", ondelete='restrict', track_visibility='onchange')
    current_asesi_step = fields.Integer(string='Current Asesi Step', track_visibility='onchange')
    current_asesor_step = fields.Integer(string='Current Asesor Step', track_visibility='onchange')
    signature_asesi = fields.Text(string="Tanda Tangan Asesi", track_visibility='onchange')
    signature_asesor = fields.Text(string="Tanda Tangan Asesor", track_visibility='onchange')
    requested_date = fields.Date(string="Tanggal Request", track_visibility='onchange')
    approved_date = fields.Date(string="Tanggal Approve", track_visibility='onchange')
    state = fields.Selection(
        [('draft', 'Draft'), ('pic_approval', 'PIC Approval'), ('submitted', 'Submitted'), ('confirmed', 'Confirmed'), ('approved', 'Approved'),
         ('rejected', 'Rejected'), ('rescheduled', 'Rescheduled'), ('cancelled', 'Cancelled'), ('completed', 'Completed')],
        string="Status", track_visibility='onchange', default="draft")
    asesi_completed = fields.Boolean(string='Asesi Selesai', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    # ADMIN LSPP
    admin_lsp = fields.Many2one('res.users', string="Admin LSP", track_visibility='onchange')
    nama_admin_lsp = fields.Char(string="Nama Admin LSP", readonly=True, store=True, compute="_get_admin_lsp_name", track_visibility='onchange')
    tanggal_uji = fields.Date(string="Tanggal Uji", track_visibility='onchange')
    waktu_uji = fields.Float(string='Waktu Ujian', track_visibility='onchange')
    tuk = fields.Many2one('sis.md.tuk', string="TUK", track_visibility='onchange')
    signature_admin = fields.Text(string="TTD Admin", track_visibility='onchange')
    admin_sign_date = fields.Date(string="Tanggal Sign Admin LSPP", track_visibility='onchange')

    # TUJUAN ASESMEN (1)
    tipe_pembayaran = fields.Selection([(1, 'Pribadi'), (2, 'Perusahaan')], string="Tipe Pembayaran", track_visibility='onchange')
    #tujuan_asesmen = fields.Many2one('sis.md.metode_uji', string="Tujuan Asesmen", track_visibility='onchange')
    #tujuan_asesmen = fields.Many2one('sis.md.tujuan_asesmen', string="Tujuan Asesmen", track_visibility='onchange')
    tujuan_asesmen2 = fields.Many2one('sis.md.tujuan_asesmen', string="Tujuan Asesmen", track_visibility='onchange')
    sector = fields.Selection([(1, 'Syariah'), (2, 'Konvensional')], string="Sektor", track_visibility='onchange')
    #tujuan_asesmen = fields.Selection(
    #    [('sertifikasi', 'Sertifikasi'), ('sertifikasi_ulang', 'Sertifikasi Ulang'),
    #     ('pkt', 'Pengakuan Kompetensi Terkini'), ('rekognisi', 'Rekognisi Pembelajaran Lampau'), ('other', 'Lainnya')],
    #    string="Tipe Pembayaran", track_visibility='onchange', default="sertifikasi")

    # PERMOHONAN ASESMEN (2A)
    documents = fields.One2many('sis.asesmen.document', 'asesmen', string="Bukti Kelengkapan Pemohon", track_visibility='onchange')
    signature_asesi_2a = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_2a_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    admin_recommendation = fields.Selection([(1, 'Diterima'), (2, 'Tidak Diterima')], string="Rekomendasi Admin LSP", track_visibility='onchange')
    admin_notes = fields.Text(string="Catatan Admin LSP", track_visibility='onchange')

    # ASESMEN MANDIRI (2B)
    unit_competencies = fields.One2many('sis.asesmen.unit_competency', 'asesmen', string="Unit Kompetensi", track_visibility='onchange')
    invoice = fields.Many2one('sis.invoice', string="Invoice", ondelete='restrict', track_visibility='onchange')
    payment_token = fields.Char(string="Payment Token", track_visibility='onchange')
    payment_unique = fields.Char(string="Payment Unique", track_visibility='onchange')
    signature_asesi_2b = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_2b_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_2b = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_2b_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')
    asesor_recommendation_2b = fields.Selection([(1, 'Kompeten'), (2, 'Tidak Kompeten')], string="Rekomendasi Asesor", track_visibility='onchange')
    asesor_recommendation_note_2b = fields.Text(string="Catatan Asesor", track_visibility='onchange')

    # ASESMEN ACTIVITY (4A)
    asesmen_activities = fields.One2many('sis.asesmen.activity', 'asesmen', string="Kegiatan Asesmen", track_visibility='onchange')
    signature_asesi_3a = fields.Text(string="3A TTD Asesi", track_visibility='onchange')
    signature_asesi_3a_date = fields.Date(string="3A Asesi Signed Date", track_visibility='onchange')
    signature_asesor_3a = fields.Text(string="3A TTD Asesor", track_visibility='onchange')
    signature_asesor_3a_date = fields.Date(string="3A Asesor Signed Date", track_visibility='onchange')
    asesor_note_4a = fields.Text(string="Catatan Asesor", track_visibility='onchange')

    # PRA-ASESMEN (4B)
    #evident1 = fields.Char(string="Bukti Dikumpulkan 1", track_visibility='onchange')
    evident1 = fields.Selection([(1, 'Verifikasi Portofolio'), (2, 'Observasi Langsung')], string="Bukti 1", track_visibility='onchange')
    evident2 = fields.Text(string="Bukti Dikumpulkan 2", track_visibility='onchange')
    evident_write = fields.Boolean(string='Hasil Tes Tulis', track_visibility='onchange')
    evident_oral = fields.Boolean(string='Hasil Tes Lisan', track_visibility='onchange')
    evident_interview = fields.Boolean(string='Hasil Tes Wawancara', track_visibility='onchange')
    reschedule_date = fields.Date(string="Tanggal Jadwal Ulang", track_visibility='onchange')
    reschedule_time = fields.Float(string='Waktu Jadwal Ulang', track_visibility='onchange')
    reschedule_reason = fields.Text(string="Alasan Jadwal Ulang", track_visibility='onchange')
    signature_asesi_3b = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_3b_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_3b = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_3b_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # BUKTI TAMBAHAN (5)
    etests = fields.One2many('sis.asesmen.etest', 'asesmen', string="Jawaban Etest", track_visibility='onchange')
    signature_asesi_4 = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_4_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_4 = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_4_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # CVP (6A)
    additional_evident_note = fields.Char(string="Bukti Tambahan Note", track_visibility='onchange')
    asesor_recommendation = fields.Selection(
        [(1, 'Kompeten'), (2, 'Belum Kompeten'), (3, 'Uji Demonstrasi')],
        string="Rekomendasi Asesor", track_visibility='onchange')
    cvp = fields.One2many('sis.asesmen.cvp', 'asesmen', string="Dokumen Portofolio", track_visibility='onchange')
    cvp_elements = fields.One2many('sis.asesmen.cvp_element', 'asesmen', string="Elemen CVP", track_visibility='onchange')
    signature_asesi_5a = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_5a_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_5a = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_5a_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # PERTANYAAN WAWANCARA (6B)
    competency_evidences = fields.One2many('sis.asesmen.competency_evident', 'asesmen', string="Bukti Kompetensi", track_visibility='onchange')
    interview_questions = fields.One2many('sis.asesmen.interview_question', 'asesmen', string="Pertanyaan Wawancara", track_visibility='onchange')
    signature_asesi_5b = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_5b_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_5b = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_5b_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # KEPUTUSAN ASESMEN (7A)
    asesmen_method1 = fields.Boolean(string='Unit Kompetensi', track_visibility='onchange')
    asesmen_method2 = fields.Boolean(string='Observasi Demonstrasi', track_visibility='onchange')
    asesmen_method3 = fields.Boolean(string='Portofolio', track_visibility='onchange')
    asesmen_method4 = fields.Boolean(string='Pertanyaan Pihak Ketiga Pertanyaan Wawancara', track_visibility='onchange')
    asesmen_method5 = fields.Boolean(string='Pertanyaan Lisan', track_visibility='onchange')
    asesmen_method6 = fields.Boolean(string='Pertanyaan Tertulis', track_visibility='onchange')
    asesmen_method7 = fields.Boolean(string='Proyek Kerja', track_visibility='onchange')
    asesmen_method8 = fields.Boolean(string='Lainnya', track_visibility='onchange')
    follow_action = fields.Text(string="Tindak Lanjut", track_visibility='onchange')
    asesor_comment = fields.Text(string="Komentar / Observasi Asesor", track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten?', track_visibility='onchange')
    tanggal_uji_selesai = fields.Date(string="Tanggal Uji Selesai", track_visibility='onchange')
    signature_asesi_6a = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_6a_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')
    signature_asesor_6a = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_6a_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # UMPAN BALIK (7B)
    feedback_comment = fields.Text(string="Komentar Umpan Balik", track_visibility='onchange')
    feedbacks = fields.One2many('sis.asesmen.feedback', 'asesmen', string="Umpan Balik", track_visibility='onchange')

    # BANDING (7C)
    is_objection = fields.Boolean(string='Banding?', track_visibility='onchange')
    objective_reason = fields.Text(string="Alasan Banding", track_visibility='onchange')
    objections = fields.One2many('sis.asesmen.objection', 'asesmen', string="Banding", track_visibility='onchange')
    signature_asesi_6c = fields.Text(string="TTD Asesi", track_visibility='onchange')
    signature_asesi_6c_date = fields.Date(string="Asesi Signed Date", track_visibility='onchange')

    # LAPORAN (8)
    asesmen_aspect = fields.Text(string="Aspek Positif/Negatif dalam Asesmen", track_visibility='onchange')
    rejection_note = fields.Text(string="Pencatatan Penolakan Hasil Asesmen", track_visibility='onchange')
    improvement_advise = fields.Text(string="Saran Perbaikan", track_visibility='onchange')
    asesor_note = fields.Text(string="Catatan Asesor", track_visibility='onchange')
    asesi_reports = fields.One2many('sis.asesmen.asesi_report', 'asesmen', string="Asesi Report", track_visibility='onchange')
    signature_asesor_7 = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_7_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # MENINJAU PROSES (9)
    asesmen_principles = fields.One2many('sis.asesmen.principle', 'asesmen', string="Kesesuaian dengan Prinsip Asesmen", track_visibility='onchange')
    asesmen_principle_note = fields.Text(string="Rekomendasi Perbaikan Prinsip Asesmen", track_visibility='onchange')
    competency_dimensions = fields.One2many('sis.asesmen.competency_dimension', 'asesmen', string="Pemenuhan Dimensi Kompetensi", track_visibility='onchange')
    competency_dimension_note = fields.Text(string="Rekomendasi Perbaikan Dimensi Kompetensi", track_visibility='onchange')
    reviewer_note = fields.Text(string="Catatan Peninjau", track_visibility='onchange')
    signature_asesor_9 = fields.Text(string="TTD Asesor", track_visibility='onchange')
    signature_asesor_9_date = fields.Date(string="Asesor Signed Date", track_visibility='onchange')

    # VALIDASI (10)
    pre_asesmen = fields.Boolean(string="Sebelum Asesmen", track_visibility='onchange')
    within_asesmen = fields.Boolean(string="Pada Saat Asesmen", track_visibility='onchange')
    post_asesmen = fields.Boolean(string="Sesudah Asesmen", track_visibility='onchange')

    prepare_validation_process = fields.One2many('sis.asesmen.prepare_validation_process', 'asesmen', string="Menyiapkan Proses Validasi", track_visibility='onchange')
    relevan_person = fields.One2many('sis.asesmen.relevan_person', 'asesmen', string="Orang yang relevan", track_visibility='onchange')
    comparative_reference = fields.One2many('sis.asesmen.comparative_reference', 'asesmen', string="Menyiapkan Proses Validasi", track_visibility='onchange')
    comparative_reference_other = fields.Text(string="Tulis acuan pembanding lainnya", track_visibility='onchange')
    # comparative_reference_other_check = fields.Boolean(string="Acuan pembanding lainnya", track_visibility='onchange')
    related_documents = fields.One2many('sis.asesmen.related_documents', 'asesmen', string="Dokument Terkait", track_visibility='onchange')

    pro_aktif = fields.Boolean(string='Pro aktif', track_visibility='onchange')
    aktif_listening = fields.Boolean(string='Aktif Listenin', track_visibility='onchange')
    communication_skills_other = fields.Text(string="Tulis keterampilan komunikasi lainnya",
                                             track_visibility='onchange')
    communication_skills_other2 = fields.Text(string="Tulis keterampilan komunikasi lainnya",
                                              track_visibility='onchange')

    validation_aspects = fields.One2many('sis.asesmen.validation_aspects', 'asesmen', string="Aspek-Aspek Dalam Kegiatan Validasi", track_visibility='onchange')
    validation_finding_and_recommendations = fields.One2many('sis.asesmen.finding_and_recommendations', 'asesmen', string="Memberikan kontribusi untuk hasil asesmen", track_visibility='onchange')
    assessment_improvements = fields.One2many('sis.asesmen.improvements', 'asesmen', string="Rencana Implementasi perubahan/perbaikan pelaksanaan asesmen", track_visibility='onchange')

    @api.onchange('skema_sertifikasi')
    def _onchange_bidang_uji(self):
        if self.kegiatan:
            return {'domain': {'bidang_uji': [('id', '=', self.skema_sertifikasi.bidang_uji.id)]}}
        else:
            return {'domain': {'bidang_uji': []}}

    @api.onchange('kegiatan')
    def _onchange_kegiatan_sesi(self):
        if self.kegiatan:
            return {'domain': {'kegiatan_sesi': [('kegiatan', '=', self.kegiatan.id)]}}
        else:
            return {'domain': {'kegiatan_sesi': []}}

    @api.onchange('kegiatan_sesi')
    def _onchange_kegiatan_skema(self):
        if self.kegiatan_sesi:
            return {'domain': {'kegiatan_skema': [('kegiatan', '=', self.kegiatan.id), ('sesi', '=', self.kegiatan_sesi.id)]}}
        else:
            return {'domain': {'kegiatan_skema': []}}

    @api.onchange('kegiatan_skema')
    def _onchange_kegiatan_peserta(self):
        if self.kegiatan_skema:
            return {'domain': {
                'kegiatan_peserta': [('kegiatan', '=', self.kegiatan.id), ('sesi', '=', self.kegiatan_sesi.id), ('skema_sertifikasi', '=', self.kegiatan_skema.id)]}}
        else:
            return {'domain': {'kegiatan_peserta': []}}

    @api.depends('peserta')
    def _get_name(self):
        for r in self:
            if r.tujuan_asesmen2:
                r.name = str(r.tujuan_asesmen2.name)
            if r.peserta:
                r.name = r.name + ' - ' + str(r.peserta.name)
            if r.skema_sertifikasi:
                r.name = r.name + ' - ' + str(r.skema_sertifikasi.name)
            if r.tanggal_uji:
                r.name = r.name + ' - ' + str(r.tanggal_uji)

    @api.depends('peserta')
    def _get_detail_peserta(self):
        for r in self:
            if r.peserta.name:
                nama_peserta = r.peserta.name
                r.nama_peserta = nama_peserta
            if r.peserta.institusi:
                r.institusi = r.peserta.institusi

    @api.depends('asesor_1')
    def _get_asesor_f_name(self):
        for r in self:
            r.nama_asesor_1 = r.asesor_1.name

    @api.depends('admin_lsp')
    def _get_admin_lsp_name(self):
        for r in self:
            print(r.admin_lsp)
            r.nama_admin_lsp = r.admin_lsp.name

    @api.depends('skema_sertifikasi')
    def _get_nomor_skema(self):
        for r in self:
            print(r.skema_sertifikasi)
            #r.nomor_skema = r.skema_sertifikasi.no_schema.name
            r.nomor_skema = ''

    @api.multi
    def action_notif_asesor(self):
        content = {}
        current_date = date.today().strftime('%d %B %Y')

        local_context = self.env.context.copy()
        local_context.update({
            'asesor_email': self.asesor_1.email,
            'asesor_name': self.asesor_1.name,
            'tanggal_uji': self.tanggal_uji,
            'waktu_uji': self.waktu_uji,
            'bidang_uji': self.bidang_uji.name,
            'skema_sertifikasi': self.skema_sertifikasi.name,
            'asesi_name': self.peserta.name,
            'institution': self.institusi.name
        })
        template = self.env.ref('sis_asesmen.email_notif_asesor_template')
        template.with_context(local_context).send_mail(self.id, force_send=True)
        #raise exceptions.Warning('Email Konfirmasi Asesor berhasil terkirim')

    @api.multi
    def write(self, vals):
        today = datetime.now().strftime('%Y-%m-%d')
        document_competent = True

        asesmen = super(Asesmen, self).write(vals)
        # asesmen_documents = self.env['sis.asesmen.document'].search([('asesmen', '=', self.id), ('is_mandatory', '=', 1)])
        # asesmen_documents_len = len(asesmen_documents)
        # asesmen_document_competents = self.env['sis.asesmen.document'].search([('asesmen', '=', self.id), ('is_competent', '=', 1)])
        # asesmen_document_competents_len = len(asesmen_document_competents)
        # if asesmen_documents_len <= asesmen_document_competents_len and int(asesmen_documents_len) > 0:
        #     if 'stop_write_recursion' not in self.env.context:
        #         if self.state == 'draft' or self.state == 'submitted':
        #             signature_admin = self.admin_lsp.signature_image or ''
        #             self.with_context(stop_write_recursion=1).write({'admin_sign_date': today})
        #             self.with_context(stop_write_recursion=1).write({'signature_admin': signature_admin})
        #             self.with_context(stop_write_recursion=1).write({'state': 'confirmed'})
        asesmen_documents = self.env['sis.asesmen.document'].search([('asesmen', '=', self.id), ('is_mandatory', '=', 'mandatory')])
        if asesmen_documents:
            for ad in asesmen_documents:
                print(ad.is_competent)
                if ad.is_competent == 2 or ad.is_competent is None or ad.is_competent is False:
                    document_competent = False
        else:
            document_competent = False

        if document_competent:
            current_lsp_admin = self.env.uid
            if 'stop_write_recursion' not in self.env.context:
                if self.state == 'pic_approval' or self.state == 'submitted':
                    signature_admin = ''
                    res_user = self.env['res.users'].search([('id', '=', current_lsp_admin)])
                    for ru in res_user:
                        signature_admin = ru.signature_image or ''
                    self.with_context(stop_write_recursion=1).write({'admin_lsp': current_lsp_admin})
                    self.with_context(stop_write_recursion=1).write({'admin_sign_date': today})
                    self.with_context(stop_write_recursion=1).write({'signature_admin': signature_admin})
                    self.with_context(stop_write_recursion=1).write({'state': 'confirmed'})
                    self.with_context(stop_write_recursion=1).write({'admin_recommendation': 1})

        return asesmen

class AsesmenDocument(models.Model):
    _name = 'sis.asesmen.document'
    _inherit = 'mail.thread'
    _description = 'Asesmen Document'

    #is_exist = fields.Boolean(string='Ada', track_visibility='onchange')
    #is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    is_mandatory = fields.Selection([('mandatory', 'Mandatory'), ('non_mandatory', 'Non-Mandatory')], string="Mandatory", store=True, compute="_get_mandatory", track_visibility='onchange')
    is_exist = fields.Selection([(1, 'Ada'), (2, 'Tidak Ada')], string="Ada", track_visibility='onchange')
    is_competent = fields.Selection([(1, 'Valid'), (2, 'Tidak Valid')], string="Valid", track_visibility='onchange')
    #document = fields.Many2one('sis.kontak.dokumen', string="Dokumen", track_visibility='onchange')
    document = fields.Many2one('sis.md.syarat_sertifikasi', string="Dokumen", track_visibility='onchange')
    name = fields.Char(string='Nama Dokumen', track_visibility='onchange', store=True, compute="_get_document_name")
    document_file = fields.Text(string="File", track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    @api.depends('document')
    def _get_document_name(self):
        for r in self:
            r.name = r.document.name

    @api.depends('document')
    def _get_mandatory(self):
        for r in self:
            r.is_mandatory = r.document.classification

class AsesmenUnitCompetency(models.Model):
    _name = 'sis.asesmen.unit_competency'
    _inherit = 'mail.thread'
    _description = 'Asesmen Unit Kompetensi'

    name = fields.Char(string='Unit Kompetensi', track_visibility='onchange', store=True, compute="_get_uk_name")
    #element = fields.Text(string="Elemen", track_visibility='onchange')
    element = fields.Many2one('sis.md.element_uk', string="Element", track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    bukti_relevan = fields.Char(string='Bukti Relevan', track_visibility='onchange')
    bukti_relevan_link = fields.Char(string='Bukti Relevan Link', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    @api.depends('element')
    def _get_uk_name(self):
        for r in self:
            r.name = r.element.id_unit_kompetensi.title

class AsesmenActivity(models.Model):
    _name = 'sis.asesmen.activity'
    _inherit = 'mail.thread'
    _description = 'Asesmen Kegiatan'

    name = fields.Text(string="Nama", track_visibility='onchange')
    notes = fields.Text(string="Notes", track_visibility='onchange')
    is_checked = fields.Boolean(string='Ya / Tidak', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenEtest(models.Model):
    _name = 'sis.asesmen.etest'
    _inherit = 'mail.thread'
    _description = 'Asesmen Etest'

    jawaban = fields.Char(string='Jawaban', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenCvp(models.Model):
    _name = 'sis.asesmen.cvp'
    _inherit = 'mail.thread'
    _description = 'Asesmen CVP'

    document = fields.Text(string='Dokumen Portfolio', track_visibility='onchange')
    # is_valid = fields.Boolean(string='Valid', track_visibility='onchange')
    # is_original = fields.Boolean(string='Asli', track_visibility='onchange')
    # is_new = fields.Boolean(string='Terkini', track_visibility='onchange')
    # is_competent = fields.Boolean(string='Memadai', track_visibility='onchange')
    is_valid = fields.Selection([(1, 'Valid'), (2, 'Tidak Valid')], string="Valid", track_visibility='onchange')
    is_original = fields.Selection([(1, 'Asli'), (2, 'Tidak Asli')], string="Asli", track_visibility='onchange')
    is_new = fields.Selection([(1, 'Baru'), (2, 'Tidak Baru')], string="Terkini", track_visibility='onchange')
    is_competent = fields.Selection([(1, 'Kompeten'), (2, 'Tidak Kompeten')], string="Memadai", track_visibility='onchange')
    bukti_relevan_link = fields.Char(string='Bukti Relevan Link', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenCvpElement(models.Model):
    _name = 'sis.asesmen.cvp_element'
    _inherit = 'mail.thread'
    _description = 'Asesmen CVP Element'

    #element = fields.Char(string='Elemen', track_visibility='onchange')
    element = fields.Many2one('sis.md.element_uk', string="Element", track_visibility='onchange')
    materi = fields.Text(string="Materi", compute="_get_element_name", track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    @api.depends('element')
    def _get_element_name(self):
        for r in self:
            r.materi = r.element.criteria

class AsesmenCompetencyEvident(models.Model):
    _name = 'sis.asesmen.competency_evident'
    _inherit = 'mail.thread'
    _description = 'Asesmen Bukti Kompetensi'

    name = fields.Char(string='Bukti Kompetensi', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    bukti_relevan_link = fields.Char(string='Bukti Relevan Link', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenInterviewQuestion(models.Model):
    _name = 'sis.asesmen.interview_question'
    _inherit = 'mail.thread'
    _description = 'Asesmen Pertanyaan Wawancara'

    question = fields.Char(string='Pertanyaan Wawancara', track_visibility='onchange')
    answer = fields.Char(string='Kesimpulan Jawaban', track_visibility='onchange')
    #is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    is_competent = fields.Selection([(1, 'Ya'), (2, 'Tidak')], string="Ya / Tidak", track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenFeedback(models.Model):
    _name = 'sis.asesmen.feedback'
    _inherit = 'mail.thread'
    _description = 'Asesmen Umpan Balik'

    component = fields.Text(string='Komponen', track_visibility='onchange')
    note = fields.Text(string='Komentar Asesi', track_visibility='onchange')
    #is_competent = fields.Boolean(string='Ya / Tidak', track_visibility='onchange')
    is_competent = fields.Selection([(1, 'Ya'), (2, 'Tidak')], string="Ya / Tidak", track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenObjection(models.Model):
    _name = 'sis.asesmen.objection'
    _inherit = 'mail.thread'
    _description = 'Asesmen Banding'

    question = fields.Text(string='Pertanyaan', track_visibility='onchange')
    option = fields.Boolean(string='Ya / Tidak', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenAsesiReport(models.Model):
    _name = 'sis.asesmen.asesi_report'
    _inherit = 'mail.thread'
    _description = 'Asesmen Asesi Report'

    peserta = fields.Many2one('sis.kontak.partner', string='Peserta', track_visibility='onchange')
    peserta_name = fields.Char(related="peserta.name", store=False)
    # note = fields.Text(string='Keterangan', track_visibility='onchange')
    unit_ids = fields.One2many('sis.asesmen.reports.unit_ids', 'asesi_report', string="Unit Kompetensi Yang Belum Memenuhi Kriteria", track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    _sql_constraints =  [
        ('peserta_asesmen_uniq', 'unique(peserta,asesmen)',
         ("Peserta pada daftar Laporan Asesmen tidak boleh sama")
         )
    ]


class AsesmenAsesiPrinciple(models.Model):
    _name = 'sis.asesmen.principle'
    _inherit = 'mail.thread'
    _description = 'Prinsip Asesmen'

    aspect = fields.Text(string='Aspek yang Ditinjau', track_visibility='onchange')
    is_valid = fields.Boolean(string='Validitas', track_visibility='onchange')
    is_reliable = fields.Boolean(string='Reliabel', track_visibility='onchange')
    is_flexible = fields.Boolean(string='Fleksibel', track_visibility='onchange')
    is_fair = fields.Boolean(string='Adil', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

class AsesmenAsesiCompetencyDimension(models.Model):
    _name = 'sis.asesmen.competency_dimension'
    _inherit = 'mail.thread'
    _description = 'Asesmen Dimensi Kompetensi'

    dimension = fields.Text(string='Dimensi Kompetensi', track_visibility='onchange')
    is_task_skills = fields.Boolean(string='Task Skills', track_visibility='onchange')
    is_task_management_skills = fields.Boolean(string='Task Management Skills', track_visibility='onchange')
    is_contingency_management_skills = fields.Boolean(string='Contingency Management Skills', track_visibility='onchange')
    is_environment_skills = fields.Boolean(string='isEnvironmentSkills', track_visibility='onchange')
    is_transfer_skills = fields.Boolean(string='Transfer Skills', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')



class AsesmenPrepareValidationProcess(models.Model):
    _name = 'sis.asesmen.prepare_validation_process'
    _inherit = 'mail.thread'
    _description = 'Asesmen Menyiapkan proses validasi'

    name = fields.Text(string='Nama', track_visibility='onchange')
    group = fields.Text(string='group', track_visibility='onchange')
    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')


    # relevan_person = fields.One2many('sis.asesmen.relevan_person', 'asesmen', string="Orang yang relevan", track_visibility='onchange')
class AsesmenRelevanPerson(models.Model):
    _name = 'sis.asesmen.relevan_person'
    _inherit = 'mail.thread'
    _description = 'Asesmen Orang Yang Relevan'

    name = fields.Text(string='Label', track_visibility='onchange')
    # member = fields.Text(string='Nama', track_visibility='onchange')
    # member = fields.One2many('sis.asesmen.relevan_person.member', string='Nama', track_visibility='onchange')
    member = fields.Many2one('sis.kontak.partner', string="member", ondelete='restrict', track_visibility='onchange')
    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    discussion_result = fields.Text(string='Hasil Konfirmasi/Diskusi', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')


    # comparative_reference = fields.One2many('sis.asesmen.comparative_reference', 'asesmen', string="Menyiapkan Proses Validasi", track_visibility='onchange')

class AsesmenComparativeReference(models.Model):
    _name = 'sis.asesmen.comparative_reference'
    _inherit = 'mail.thread'
    _description = 'Asesmen Acuan Pembanding'

    name = fields.Text(string='Label', track_visibility='onchange')
    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    # related_documents = fields.One2many('sis.asesmen.related_documents', 'asesmen', string="Document Terkait", track_visibility='onchange')

class AsesmenRelatedDocuments(models.Model):
    _name = 'sis.asesmen.related_documents'
    _inherit = 'mail.thread'
    _description = 'Asesmen Document Terkait'

    name = fields.Text(string='Label', track_visibility='onchange')
    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

# validationAspects = fields.One2many('sis.asesmen.validation_aspects', 'asesmen', string="Aspek-Aspek Dalam Kegiatan Validasi", track_visibility='onchange')

class AsesmenValidationAspects(models.Model):
    _name = 'sis.asesmen.validation_aspects'
    _inherit = 'mail.thread'
    _description = 'Asesmen Aspek-Aspek Dalam Kegiatan Validasi'

    name = fields.Text(string='Label', track_visibility='onchange')
    is_proof_rules_v_checked = fields.Boolean(string='V', track_visibility='onchange')
    is_proof_rules_a_checked = fields.Boolean(string='A', track_visibility='onchange')
    is_proof_rules_t_checked = fields.Boolean(string='T', track_visibility='onchange')
    is_proof_rules_m_checked = fields.Boolean(string='M', track_visibility='onchange')
    is_assessment_principle_v_checked = fields.Boolean(string='V', track_visibility='onchange')
    is_assessment_principle_r_checked = fields.Boolean(string='R', track_visibility='onchange')
    is_assessment_principle_f1_checked = fields.Boolean(string='F1', track_visibility='onchange')
    is_assessment_principle_f2_checked = fields.Boolean(string='F2', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    # validation_finding_and_recommendations = fields.One2many('sis.asesmen.finding_and_recommendations', 'asesmen', string="Memberikan kontribusi untuk hasil asesmen", track_visibility='onchange')
class AsesmenFindingAndRecomendation(models.Model):
    _name = 'sis.asesmen.finding_and_recommendations'
    _inherit = 'mail.thread'
    _description = 'Memberikan kontribusi untuk hasil asesmen'

    finding = fields.Text(string='Temuan', track_visibility='onchange')
    recomendation = fields.Text(string='Temuan', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')

    # assessment_improvements = fields.One2many('sis.asesmen.assessment_improvements', 'asesmen', string="Rencana Implementasi perubahan/perbaikan pelaksanaan asesmen", track_visibility='onchange')

class AsesmenImprovements(models.Model):
    _name = 'sis.asesmen.improvements'
    _inherit = 'mail.thread'
    _description = 'Rencana Implementasi perubahan/perbaikan pelaksanaan asesmen '

    fixing_activity = fields.Text(string='Kegiatan', track_visibility='onchange')
    fixing_date = fields.Date(string='Waktu', track_visibility='onchange')
    responsible_person = fields.Text(string='Penanggung Jawab', track_visibility='onchange')
    asesmen = fields.Many2one('sis.asesmen', string="Asesmen", track_visibility='onchange')


class AsesmenAsesiReportUnit(models.Model):
    _name = 'sis.asesmen.reports.unit_ids'
    _inherit = 'mail.thread'
    _description = 'Unit Kompetensi Yang Belum Memenuhi Kriteria'

    is_checked = fields.Boolean(string='Belum Memenuhi Kriteria', track_visibility='onchange')
    competency_id = fields.Many2one('sis.md.unit_kompetensi',string="Kompetensi yang belum memenuhi Kriteria", track_visibility='onchange')
    competency_name = fields.Char(string="Judul Unit Kompetensi", related="competency_id.title", track_visibility='onchange')
    asesi_report = fields.Many2one('sis.asesmen.asesi_report', string="Asesmen", track_visibility='onchange')

