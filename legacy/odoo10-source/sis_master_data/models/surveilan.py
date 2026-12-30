# -*- coding: utf-8 -*-

from odoo import models, fields, api

class SurveilanAssessmentCategory(models.Model):
    _name = 'sis.md.surveilan.assessment_category'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Surveilan Assessment Category'

    sequence = fields.Integer(string='Sequence', default=1)
    name = fields.Char(string='Judul Kategori Asesmen Surveilan', required=True, track_visibility='onchange')
    code = fields.Char(string='Kode Kategori', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class SurveilanAssessmentQuestion(models.Model):
    _name = 'sis.md.surveilan.assessment_question'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Surveilan Assessment Question'

    sequence = fields.Integer(string='Sequence', default=1)
    name = fields.Html(string='Pertanyaan', required=True, track_visibility='onchange')
    code = fields.Char(string='Kode Pertanyaan', required=True, track_visibility='onchange')
    type = fields.Selection(
        [('form', 'Formulir Surveilan'),
         ('result', 'Hasil Surveilan')],
        track_visibility='onchange', default='form', required=True, string='Tipe Pertanyaan')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    id_surveilan_assessment_category = fields.Many2one('sis.md.surveilan.assessment_category', string="Kategori Asesmen", ondelete='cascade', track_visibility='onchange')
    #id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade', track_visibility='onchange')
    assessment_question_sub = fields.One2many('sis.md.surveilan.assessment_question_sub', 'id_assessment_question', string="Asesmen Sub Question", track_visibility='onchange')

class SurveilanAssessmentQuestionSub(models.Model):
    _name = 'sis.md.surveilan.assessment_question_sub'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Surveilan Assessment Question Sub'

    sequence = fields.Integer(string='Sequence', default=1)
    name = fields.Text(string='Sub Pertanyaan', required=True, track_visibility='onchange')
    code = fields.Char(string='Kode Sub Pertanyaan', required=True, track_visibility='onchange')
    type = fields.Selection(
        [('radio', 'Radio Button'),
         ('text', 'Text'),
         ('date', 'Date')],
        track_visibility='onchange', default='radio', required=True, string='Tipe Sub Pertanyaan')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    id_assessment_question = fields.Many2one('sis.md.surveilan.assessment_question', string="Pertanyaan Surveilan", ondelete='cascade', track_visibility='onchange')

class PaymentCategory(models.Model):
    _name = 'sis.md.payment_category'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Surveilan Payment Category'

    sequence = fields.Integer(string='Sequence', default=1)
    code = fields.Char(string='Kode Kategori Pembayaran', required=True, track_visibility='onchange')
    name = fields.Char(string='Judul Kategori Pembayaran', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    payment = fields.One2many('sis.md.payment', 'id_payment_category', string="Payment", track_visibility='onchange')

class Payment(models.Model):
    _name = 'sis.md.payment'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Surveilan Payment'

    sequence = fields.Integer(string='Sequence', default=1)
    name = fields.Char(string='Judul Pembayaran', required=True, track_visibility='onchange')
    desc = fields.Text(string='Deskripsi', track_visibility='onchange')
    image = fields.Binary(string='Image')
    id_payment_category = fields.Many2one('sis.md.surveilan.payment_category', string="Kategori Pembayaran", ondelete='cascade', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')