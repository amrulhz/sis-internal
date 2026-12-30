# -*- coding: utf-8 -*-

import math
from odoo import api, models
from odoo.exceptions import UserError


class ReportSKKomite(models.AbstractModel):
    _name = 'report.sis_kegiatan_test.report_sk_komite'
    
    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        result_records = []
        data_chunk = []
        batas_bawah = 12
        batas_atas = 20
        total_data = 0

        if docs.state=='all':
            # peserta_records = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', docs.kegiatan.id),('sesi', '=', docs.sesi.id)])
            # for peserta in peserta_records:
            #     peserta.append(peserta)
            if docs.asesor1.id and docs.asesor2.id:
                results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id),('asesor1', '=', docs.asesor1.id),('asesor2', '=', docs.asesor2.id)],order="priority asc,score desc")
            elif docs.asesor1.id:
                results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id), ('asesor1', '=', docs.asesor1.id)], order="priority asc,score desc")
            elif docs.asesor2.id:
                results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id), ('asesor2', '=', docs.asesor2.id)],order="priority asc,score desc")
            else:
                results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id)], order="priority asc,score desc")
        else:
            results = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', docs.kegiatan.id),('state', '=', docs.state)],order="priority asc,score asc")

        if docs.bidang_uji:
            #total_data = len(results)
            for result in results:
                if docs.bidang_uji.id == result.skema_sertifikasi.bidang_uji.id:
                    result_records.append(result)
                    total_data = total_data + 1

            data = {
                "hasil": result_records
            }

            # New Logic - untuk pisahkan list peserta sk komite berdasarkan batas bawah dan batas atas
            # list peserta 1 halaman dengan tanda tangan
            if total_data <= batas_bawah:
                total_page = 1
                data_chunk = list(self.divide_chunks(result_records, batas_bawah))
            # list peserta 2 halaman
            elif (total_data > batas_bawah) and (total_data <= batas_atas):
                total_page = 2
                data_chunk = list(self.divide_chunks(result_records, batas_bawah))
            # list peserta tergantung perhitungan batas atas
            else:
                total_page = total_data / batas_atas
                sisa_record = total_data % batas_atas
                # jumlah peserta pas dengan batas atas, karena itu dipecah 1 peserta di list paling akhir untuk jadi 1 halaman baru menemani tanda tangan
                if sisa_record == 0:
                    chunk_size_temp = batas_atas - 1
                    index_temp = total_page - 1
                    data_chunk = self.generate_page_chunks(result_records, batas_atas, index_temp, chunk_size_temp)
                # sisa peserta di halaman terakhir di bawah batas bawah, sehingga bisa digabung dengan tanda tangan
                elif sisa_record <= batas_bawah:
                    data_chunk = list(self.divide_chunks(result_records, batas_atas))
                    total_page = total_page + 1
                # sisa peserta di halaman terakhir diatas batas bawah, sehingga sisa peserta halaman terakhir di pecah berdasarkan batas bawah
                else:
                    #data_chunk = list(self.divide_chunks(result_records, batas_atas))
                    data_chunk = self.generate_page_chunks(result_records, batas_atas, total_page, batas_bawah)
                    total_page = total_page + 1
        else:
            raise UserError("Mohon pilih Bidang Uji dan Status Hasil Uji")
        
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': data['hasil'],
            'data_chunk': data_chunk,
            'total_data': total_data,
            'total_page': total_page
        }
        return self.env['report'].render('sis_kegiatan_test.report_sk_komite', docargs)

    def generate_page_chunks(self, result_records, batas_atas, index_temp, chunk_size_temp):
        data_chunk = list(self.divide_chunks(result_records, batas_atas))
        data_chunk_temp = list(self.divide_chunks(data_chunk[index_temp], chunk_size_temp))
        data_chunk.pop()
        data_chunk.append(data_chunk_temp[0])
        data_chunk.append(data_chunk_temp[1])
        return data_chunk

    def divide_chunks(self, l, n):
        # looping till length l
        for i in range(0, len(l), n):
            yield l[i:i + n]

class ReportHasilUjiPIC(models.AbstractModel):
    _name = 'report.sis_kegiatan_test.report_hasil_uji_pic'
    
    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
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
        else:
            raise UserError("Peserta tidak ditemukan pada Kegiatan ini")
        
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': data['hasil']
        }
        return self.env['report'].render('sis_kegiatan_test.report_hasil_uji_pic', docargs)
