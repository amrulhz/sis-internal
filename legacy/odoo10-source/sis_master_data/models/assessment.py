# -*- coding: utf-8 -*-

from odoo import models, fields, api

class AssessmentInterviewQuestion(models.Model):
    _name = 'sis.md.assessment_interview_question'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Pertanyaan Wawancara'
    _order = 'sequence'

    sequence = fields.Integer(string='Sequence', default=1)
    code = fields.Char(string='Kode Pertanyaan', required=True, track_visibility='onchange')
    name = fields.Text(string='Pertanyaan', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    sector = fields.Selection([(1, 'Syariah'), (2, 'Konvensional')], string="Sektor", track_visibility='onchange')
    id_schema = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='cascade', track_visibility='onchange')

class AssessmentFeedbackQuestion(models.Model):
    _name = 'sis.md.assessment_feedback_question'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Pertanyaan Umpan Balik'
    _order = 'sequence'

    sequence = fields.Integer(string='Sequence', default=1)
    code = fields.Char(string='Kode Pertanyaan', required=True, track_visibility='onchange')
    name = fields.Text(string='Pertanyaan', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class TujuanAsesmen(models.Model):
    _name = 'sis.md.tujuan_asesmen'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Tujuan Asesmen'

    sequence = fields.Integer(string='Sequence', default=1)
    code = fields.Char(string='Kode Tujuan Asesmen', required=True, size=35, track_visibility='onchange')
    name = fields.Char(string='Nama Tujuan Asesmen', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

