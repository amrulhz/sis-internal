# -*- coding: utf-8 -*-

from odoo import models, fields, api

class Assessment(models.Model):
    _name = 'sis.assessment'
    _inherit = 'mail.thread'
    _description = 'Assessment'

    name = fields.Char(string="Nama", compute="_get_name", track_visibility='onchange')
    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", ondelete='restrict', track_visibility='onchange')
    nama_peserta = fields.Char(string="Nama Peserta", readonly=True, store=True, compute="_get_detail_peserta", track_visibility='onchange')
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", readonly=True, store=True, compute="_get_detail_peserta")
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", ondelete='restrict', track_visibility='onchange')
    kegiatan_sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", ondelete='restrict', track_visibility='onchange')
    kegiatan_skema = fields.Many2one('sis.kegiatan.skema_sertifikasi', string="Skema Kegiatan", ondelete='restrict', track_visibility='onchange')
    kegiatan_peserta = fields.Many2one('sis.kegiatan.peserta', string="Peserta Kegiatan", track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange')
    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", ondelete='restrict', track_visibility='onchange')
    #hasil_uji = fields.Many2one('sis.test.hasil_uji', string="Hasil Uji", ondelete='restrict', track_visibility='onchange')
    tanggal_uji = fields.Date(string="Tanggal Uji", track_visibility='onchange')
    score = fields.Float(string='Nilai Hasil Uji', readonly=False, store=True, track_visibility='onchange')
    total_correct = fields.Float(string='Jawaban Benar', readonly=False, store=True, track_visibility='onchange')
    total_wrong = fields.Float(string='Jawaban Salah', readonly=False, store=True, track_visibility='onchange')
    start_time = fields.Float(string='Mulai Ujian Sesi', track_visibility='onchange')
    end_time = fields.Float(string='Selesai Ujian Sesi', track_visibility='onchange')
    actual_start_time = fields.Datetime(string='Mulai Ujian Aktual', track_visibility='onchange')
    actual_end_time = fields.Datetime(string='Selesai Ujian Aktual', track_visibility='onchange')
    asesor_1 = fields.Many2one('sis.kontak.partner', string="Asesor 1", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor_1 = fields.Char(string="Nama Asesor 1", readonly=True, store=True, compute="_get_asesor_f_name", track_visibility='onchange')
    asesor_2 = fields.Many2one('sis.kontak.partner', string="Asesor 2", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor_2 = fields.Char(string="Nama Asesor 2", readonly=True, store=True, compute="_get_asesor_s_name", track_visibility='onchange')
    active_asesor = fields.Many2one('sis.kontak.partner', string="Asesor 1", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_active_asesor = fields.Char(string="Nama Asesor 1", readonly=True, store=True, compute="_get_active_asesor_name", track_visibility='onchange')
    expert = fields.Many2one('sis.kontak.partner', string="Expert", ondelete='restrict', track_visibility='onchange')
    nama_expert = fields.Char(string="Nama Tenaga Ahli", readonly=True, store=True, compute="_get_expert_name", track_visibility='onchange')
    state = fields.Selection(
        [('new', 'New'), ('in_progress', 'In Progress'), ('pending', 'Peninjauan Lanjutan'), ('completed', 'Completed'), ('expired', 'Expired'), ('cancelled', 'Cancelled'), ('failed', 'Failed')],
        string="Status", track_visibility='onchange', default="new")
    consider_message = fields.Text(string="Catatan Banding", track_visibility='onchange')
    cancel_message = fields.Text(string="Alasan Dibatalkan", track_visibility='onchange')
    final_message = fields.Text(string="Kesimpulan Akhir", track_visibility='onchange')
    tuk_asesi = fields.Char(string="TUK Asesi", track_visibility='onchange')
    tuk_asesor_1 = fields.Char(string="TUK Asesor 1", track_visibility='onchange')
    tuk_asesor_2 = fields.Char(string="TUK Asesor 2", track_visibility='onchange')
    tuk_expert = fields.Char(string="TUK Tenaga Ahli", track_visibility='onchange')
    is_fast_track = fields.Boolean(string='Fast Track?', default=False, track_visibility='onchange')
    cvp_competent_notes = fields.Text(string="Catatan CVP", track_visibility='onchange')
    feedback_notes = fields.Text(string="Catatan Umpan Balik", track_visibility='onchange')

    #flag
    is_asesor_data_completed = fields.Boolean(string='Asesor Data', track_visibility='onchange')
    is_asesor_portfolio_completed = fields.Boolean(string='Asesor Portfolio', track_visibility='onchange')
    is_asesor_assessment_completed = fields.Boolean(string='Asesor Asesmen', track_visibility='onchange')
    is_asesor_review_completed = fields.Boolean(string='Asesor Review', track_visibility='onchange')
    is_asesor_recomendation_completed = fields.Boolean(string='Asesor Rekomendasi', track_visibility='onchange')
    is_asesor_completed = fields.Boolean(string='Asesor Completed', track_visibility='onchange')
    is_asesor_cvp_completed = fields.Boolean(string='Asesor CVP Completed', track_visibility='onchange')
    is_asesi_cvp_competent = fields.Boolean(string='Asesi CVP Competent', track_visibility='onchange')
    is_interview_question_completed = fields.Boolean(string='Pertanyaan Wawancara Completed', track_visibility='onchange')
    is_asesi_interview_questions_competent = fields.Boolean(string='Pertanyaan Wawancara Competent', track_visibility='onchange')
    is_asesi_portfolio_completed = fields.Boolean(string='Asesi Portfolio', track_visibility='onchange')
    is_asesi_assessment_completed = fields.Boolean(string='Asesi Asesmen', track_visibility='onchange')
    is_asesi_recomendation_completed = fields.Boolean(string='Asesi Rekomendasi', track_visibility='onchange')
    is_asesi_feedback_completed = fields.Boolean(string='Asesi Umpan Balik', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    is_consider = fields.Boolean(string='Banding', track_visibility='onchange')
    is_button_enabled = fields.Boolean(string='Button Enabled', track_visibility='onchange')

    # submodel
    documents = fields.One2many('sis.assessment.document', 'assessment', string="Dokumen", track_visibility='onchange')
    document_questions = fields.One2many('sis.assessment.document_question', 'assessment', string="Pertanyaan Dokumen", track_visibility='onchange')
    preinterview_questions = fields.One2many('sis.assessment.preinterview_question', 'assessment', string="Pertanyaan Wawancara", track_visibility='onchange')
    feedback_questions = fields.One2many('sis.assessment.feedback_question', 'assessment', string="Umpan Balik", track_visibility='onchange')
    portfolios = fields.One2many('sis.assessment.portfolio', 'assessment', string="Portfolio", track_visibility='onchange')
    results = fields.One2many('sis.assessment.result', 'assessment', string="Asesmen", track_visibility='onchange')
    additional_questions = fields.One2many('sis.assessment.additional_question', 'assessment', string="Soal Tambahan", track_visibility='onchange')
    reviews = fields.One2many('sis.assessment.result.review', 'assessment', string="Review", track_visibility='onchange')

    @api.depends('peserta', 'kegiatan')
    def _get_name(self):
        for r in self:
            if r.peserta and r.kegiatan:
                r.name = 'Asessment ' + str(r.peserta.name) + ' - ' + str(r.kegiatan.name)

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

    @api.depends('asesor_2')
    def _get_asesor_s_name(self):
        for r in self:
            r.nama_asesor_2 = r.asesor_2.name

    @api.depends('active_asesor')
    def _get_active_asesor_name(self):
        for r in self:
            r.nama_active_asesor = r.active_asesor.name

    @api.depends('expert')
    def _get_expert_name(self):
        for r in self:
            r.nama_expert = r.expert.name

    @api.multi
    def print_report_fr_ia_08(self):
        data = {}
        data_temp = {
            'assessment_id': self.id
        }
        data['form'] = data_temp
        print(data['form'])
        return self.env['report'].get_action(self, 'sis_assessment.report_fr_ia_08', data=data)

    @api.multi
    def print_report_apl_01(self):
        data = {}
        data_temp = {
            'assessment_id': self.id
        }
        data['form'] = data_temp
        print(data['form'])
        return self.env['report'].get_action(self, 'sis_assessment.report_apl_01', data=data)

    @api.multi
    def print_report_apl_02(self):
        data = {}
        data_temp = {
            'assessment_id': self.id
        }
        data['form'] = data_temp
        print(data['form'])
        return self.env['report'].get_action(self, 'sis_assessment.report_apl_02', data=data)

class AssessmentDocument(models.Model):
    _name = 'sis.assessment.document'
    _inherit = 'mail.thread'
    _description = 'Assessment Document'

    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    document = fields.Many2one('sis.kontak.dokumen', string="Dokumen", track_visibility='onchange')
    name = fields.Char(string='Nama Dokumen', track_visibility='onchange', store=True, compute="_get_document_name")
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

    @api.depends('document')
    def _get_document_name(self):
        for r in self:
            r.name = r.document.name

class AssessmentDocumentQuestion(models.Model):
    _name = 'sis.assessment.document_question'
    _inherit = 'mail.thread'
    _description = 'Assessment Document Question'

    question = fields.Text(string='Pertanyaan', track_visibility='onchange')
    is_valid = fields.Boolean(string='Valid', track_visibility='onchange')
    is_original = fields.Boolean(string='Asli', track_visibility='onchange')
    is_new = fields.Boolean(string='Terkini', track_visibility='onchange')
    is_mandatory = fields.Boolean(string='Mandatory', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

class AssessmentPreinterviewQuestion(models.Model):
    _name = 'sis.assessment.preinterview_question'
    _inherit = 'mail.thread'
    _description = 'Assessment Pre-Interview Question'

    question = fields.Text(string='Pertanyaan', track_visibility='onchange')
    answer = fields.Boolean(string='Valid', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

class AssessmentFeedbackQuestion(models.Model):
    _name = 'sis.assessment.feedback_question'
    _inherit = 'mail.thread'
    _description = 'Assessment Asesi Feedback Question'

    question = fields.Text(string='Pertanyaan', track_visibility='onchange')
    answer = fields.Boolean(string='Valid', track_visibility='onchange')
    note = fields.Text(string='Catatan', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

class AssessmentPortfolio(models.Model):
    _name = 'sis.assessment.portfolio'
    _inherit = 'mail.thread'
    _description = 'Assessment Portfolio'

    is_checked = fields.Boolean(string='Checked', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    portfolio_category = fields.Many2one('sis.md.portfolio.category', string="Kategori Portfolio", store=True, compute="_get_portfolio_category", track_visibility='onchange')
    portfolio_question = fields.Many2one('sis.md.skema_sertifikasi.portfolio', string="Soal Portfolio", track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

    @api.depends('portfolio_question')
    def _get_portfolio_category(self):
        for r in self:
            r.portfolio_category = r.portfolio_question.id_portfolio_category.id

class AssessmentResult(models.Model):
    _name = 'sis.assessment.result'
    _inherit = 'mail.thread'
    _description = 'Assessment Result'

    asesor = fields.Many2one('sis.kontak.partner', string="Asesor", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor = fields.Char(string="Nama Asesor", readonly=True, store=True, compute="_get_asesor_name", track_visibility='onchange')
    soal = fields.Many2one('sis.bs.pertanyaan', string="Pertanyaan", ondelete='restrict', track_visibility='onchange')
    is_answered = fields.Boolean(string='Dijawab', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

    @api.depends('asesor')
    def _get_asesor_name(self):
        for r in self:
            r.nama_asesor = r.asesor.name

class AssessmentAdditionalQuestion(models.Model):
    _name = 'sis.assessment.additional_question'
    _inherit = 'mail.thread'
    _description = 'Assessment Additional Result'

    asesor = fields.Many2one('sis.kontak.partner', string="Asesor", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor = fields.Char(string="Nama Asesor", readonly=True, store=True, compute="_get_asesor_name", track_visibility='onchange')
    soal = fields.Text(string='Soal Tambahan', track_visibility='onchange')
    jawaban = fields.Text(string='Jawaban Tambahan', track_visibility='onchange')
    is_answered = fields.Boolean(string='Dijawab', track_visibility='onchange')
    is_competent = fields.Boolean(string='Kompeten', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

    @api.depends('asesor')
    def _get_asesor_name(self):
        for r in self:
            r.nama_asesor = r.asesor.name

class AssessmentResultReview(models.Model):
    _name = 'sis.assessment.result.review'
    _inherit = 'mail.thread'
    _description = 'Assessment Result Review'

    note = fields.Text(string='Catatan', track_visibility='onchange')
    asesor = fields.Many2one('sis.kontak.partner', string="Asesor", ondelete='restrict',  track_visibility='onchange', domain="[('category','=','asesor')]")
    nama_asesor = fields.Char(string="Nama Asesor", readonly=True, store=True, compute="_get_asesor_name", track_visibility='onchange')
    total_correct = fields.Float(string='Jawaban Kompeten', track_visibility='onchange')
    total_wrong = fields.Float(string='Jawaban Tidak Kompeten', track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')

    @api.depends('asesor')
    def _get_asesor_name(self):
        for r in self:
            r.nama_asesor = r.asesor.name

class AssessmentRule(models.Model):
    _name = 'sis.assessment.rule'
    _inherit = 'mail.thread'
    _description = 'Assessment Rule'

    name = fields.Text(string='Tata Tertib asesmen', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
