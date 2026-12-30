# -*- coding: utf-8 -*-

import math
from odoo import api, models
from odoo.exceptions import UserError

class ReportFrIa08(models.AbstractModel):
    _name = 'report.sis_assessment.report_fr_ia_08'
    
    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        print(docs.id)
        print(docs.nama_peserta)
        result_records = []
        pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', docs.kegiatan.id), ('registered_by', '=', docs.institusi.id)],order="skema_prioritas asc, nama_peserta asc")
        
        if pesertas:
            results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id),('skema_sertifikasi.bidang_uji', '=', docs.bidang_uji.id)],order="state desc")
            for peserta in pesertas:
                id_peserta = peserta.peserta.id
                for result in results:
                    if id_peserta == result.peserta_uji.id:
                        result_records.append(result)

            data = {
                "hasil": result_records
            }
        #else:
        #    raise UserError("Peserta tidak ditemukan pada Kegiatan ini")
        
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs
            #'data': data['hasil']
        }
        return self.env['report'].render('sis_assessment.report_fr_ia_08', docargs)

class ReportApl01(models.AbstractModel):
    _name = 'report.sis_assessment.report_apl_01'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        print(docs.id)

        assessment = self.env['sis.assessment'].search([('id', '=', docs.id)])
        for a in assessment:
            assessment_preinterview = a.preinterview_questions
            print(assessment_preinterview)
            for ap in assessment_preinterview:
                data_preinterview.append(
                    {
                        'id': ap.id,
                        'question': ap.question,
                        'answer': ap.answer,
                    }
                )
            print (data_preinterview)
            data = {
                'rev': '01',
                'version': '01',
                'title': a.kegiatan_skema.skema_sertifikasi.name or '',
                'schema_no': a.kegiatan_skema.skema_sertifikasi.no_schema or '',
                'asesor1': a.asesor_1.name or '',
                'asesor2': a.asesor_2.name or '',
                'asesi': a.peserta.name or '',
                'date': a.tanggal_uji or '',
                'data_preinterview': data_preinterview
            }
        print(data)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': data
        }
        return self.env['report'].render('sis_assessment.report_apl_01', docargs)

class ReportApl02(models.AbstractModel):
    _name = 'report.sis_assessment.report_apl_02'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        print(docs.id)
        data_preinterview = []
        assessment = self.env['sis.assessment'].search([('id', '=', docs.id)])
        for a in assessment:
            assessment_preinterview = a.preinterview_questions
            print(assessment_preinterview)
            for ap in assessment_preinterview:
                data_preinterview.append(
                    {
                        'id': ap.id,
                        'question': ap.question,
                        'answer': ap.answer,
                    }
                )
            print (data_preinterview)
            data = {
                'rev': '01',
                'version': '01',
                'title': a.kegiatan_skema.skema_sertifikasi.name or '',
                'schema_no': a.kegiatan_skema.skema_sertifikasi.no_schema or '',
                'asesor1': a.asesor_1.name or '',
                'asesor2': a.asesor_2.name or '',
                'asesi': a.peserta.name or '',
                'date': a.tanggal_uji or '',
                'data_preinterview': data_preinterview
            }
        print(data)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': data
        }
        return self.env['report'].render('sis_assessment.report_apl_02', docargs)

