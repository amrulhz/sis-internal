from odoo import models, api
import json

# class ReportPrintInvoice(models.AbstractModel):
#     _name = 'report.sis_invoice.laporan_invoice'
#
#     @api.model
#     def render_html(self, docids, data=None):
#         #self.model = self.env.context.get('active_model')
#         docs = self.env['sis.invoice'].browse(docids)
#         for d in docids:
#             signature = self.env['ir.config_parameter'].sudo().get_param('sis_invoice_signature_detail')
#             signature_load = json.loads(signature)
#             form_data = {
#                 'name1': signature_load['name1'],
#                 'role1': signature_load['role1'],
#                 'name2': signature_load['name2'],
#                 'role2': signature_load['role2']
#             }
#             print(form_data)
#
#             docargs = {
#                 'doc_ids': d,
#                 'doc_model': 'sis.invoice',
#                 'docs': docs,
#                 'data': form_data
#             }
#             return self.env['report'].render('sis_invoice.laporan_invoice', docargs)