import docx
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
import copy

def replace_text_in_element(el, old_text, new_text):
    texts = el.xpath('.//*[local-name()="t"]')
    full_text = ''.join([t.text or '' for t in texts])
    if old_text in full_text:
        for t in texts:
            if t.text and old_text in t.text:
                t.text = t.text.replace(old_text, new_text)
                return True
        full_replaced = full_text.replace(old_text, new_text)
        if texts:
            texts[0].text = full_replaced
            for t in texts[1:]:
                t.text = ''
            return True
    return False

def make_paragraph(text, style_name='Normal', bold_prefix=None):
    p = OxmlElement('w:p')
    pPr = OxmlElement('w:pPr')
    pStyle = OxmlElement('w:pStyle')
    pStyle.set(qn('w:val'), style_name)
    pPr.append(pStyle)
    p.append(pPr)
    
    if bold_prefix:
        r_b = OxmlElement('w:r')
        rPr_b = OxmlElement('w:rPr')
        rPr_b.append(OxmlElement('w:b'))
        r_b.append(rPr_b)
        t_b = OxmlElement('w:t')
        t_b.text = bold_prefix
        r_b.append(t_b)
        p.append(r_b)
        
    if text:
        r = OxmlElement('w:r')
        t = OxmlElement('w:t')
        t.text = text
        r.append(t)
        p.append(r)
        
    return p

def main():
    src_path = 'Proposal_Source.docx'
    out_path = 'Skripsi_BAB_I-IV_Muhammad_Syauqi.docx'
    doc = docx.Document(src_path)
    body = doc._element.body
    
    # Clone all elements
    elements = [copy.deepcopy(el) for el in body]
    print(f'Total elements cloned: {len(elements)}')
    
    # 1. Update Cover Title: "PROPOSAL SKRIPSI" -> "SKRIPSI"
    for el in elements[:25]:
        replace_text_in_element(el, 'PROPOSAL SKRIPSI', 'SKRIPSI')
        replace_text_in_element(el, 'Proposal Skripsi', 'Skripsi')

    # 2. Modify Bab 3 parts
    # In 3.7.4 Pengujian (indices 250..253):
    replace_text_in_element(elements[251], 'Contoh rencana pengujian disajikan pada Tabel 3.2.', 'Rincian skenario pengujian sistem diuraikan lebih lanjut pada Bab IV.')
    testing_table_caption = elements[252]
    testing_table = elements[253]
    replace_text_in_element(testing_table_caption, 'Tabel 3.2 Rencana Pengujian Sistem (Black-box Testing)', 'Tabel 4.9 Rencana Pengujian Sistem (Black-box Testing)')
    
    # 3.8. Instrumen Penilaian Kriteria (indices 317..324)
    replace_text_in_element(elements[317], 'Instrumen Penilaian Kriteria', '3.8. Instrumen Penilaian Kriteria')
    replace_text_in_element(elements[319], 'Tabel 3.12. Contoh Instrumen Penilaian Akhlak Santri', 'Tabel 3.2 Contoh Instrumen Penilaian Akhlak Santri')
    replace_text_in_element(elements[320], 'Tabel 3.12. Contoh Instrumen Penilaian Akhlak Santri', 'Tabel 3.2 Contoh Instrumen Penilaian Akhlak Santri')
    replace_text_in_element(elements[318], 'Tabel 3.11', 'Tabel 3.2')
    
    # 3.9. Prosedur Pengukuran Data Kriteria (indices 325..335)
    txt_325 = ''.join(elements[325].xpath('.//*[local-name()="t"]/text()'))
    if '. Prosedur Pengukuran Data Kriteria' in txt_325:
        replace_text_in_element(elements[325], '. Prosedur Pengukuran Data Kriteria', '3.9. Prosedur Pengukuran Data Kriteria')
    else:
        replace_text_in_element(elements[325], 'Prosedur Pengukuran Data Kriteria', '3.9. Prosedur Pengukuran Data Kriteria')
    replace_text_in_element(elements[326], 'Tabel 3.12', 'Tabel 3.3')
    replace_text_in_element(elements[332], 'Tabel 3.13. Instrumen dan Prosedur Pengukuran Data Kriteria', 'Tabel 3.3 Instrumen dan Prosedur Pengukuran Data Kriteria')
    
    # 3.10. Alur Pengolahan Data per Kriteria (indices 309..313)
    replace_text_in_element(elements[309], '3.9.6. Alur Pengolahan Data per Kriteria (Fuzzifikasi dan Normalisasi SAW)', '3.10. Alur Pengolahan Data per Kriteria (Fuzzifikasi dan Normalisasi SAW)')
    replace_text_in_element(elements[310], 'Tabel 3.11', 'Tabel 3.4')
    replace_text_in_element(elements[311], 'Tabel 3.11. Perlakuan Data dan Skala Penilaian Tiap Kriteria', 'Tabel 3.4 Perlakuan Data dan Skala Penilaian Tiap Kriteria')
    
    # 3.11. Indikator Keberhasilan (indices 336..343)
    replace_text_in_element(elements[336], 'Indikator Keberhasilan', '3.11. Indikator Keberhasilan')

    # 3. BAB IV: ANALISIS DAN PERANCANGAN SISTEM
    bab4_heading = make_paragraph('BAB IV. ANALISIS DAN PERANCANGAN SISTEM', style_name='Heading 1')
    
    # 4.1. Analisis Kebutuhan Sistem (indices 256..271)
    replace_text_in_element(elements[256], 'Analisis Kebutuhan Sistem', '4.1. Analisis Kebutuhan Sistem')
    replace_text_in_element(elements[257], 'Tabel 3.3 Kebutuhan Fungsional Sistem', 'Tabel 4.1 Kebutuhan Fungsional Sistem')
    replace_text_in_element(elements[263], 'Tabel 3.4 Kebutuhan Non Fungsional Sistem', 'Tabel 4.2 Kebutuhan Non Fungsional Sistem')
    replace_text_in_element(elements[266], 'Tabel 3.5 Kebutuhan Perangkat Keras', 'Tabel 4.3 Kebutuhan Perangkat Keras')
    replace_text_in_element(elements[269], 'Tabel 3.6 Kebutuhan Perangkat Lunak', 'Tabel 4.4 Kebutuhan Perangkat Lunak')
    
    # 4.2. Perancangan Sistem (indices 272)
    replace_text_in_element(elements[272], 'Perencanaan Sistem', '4.2. Perancangan Sistem')
    
    # 4.2.1. Arsitektur Sistem (like Frankie 4.2.1)
    sub_arsitektur = make_paragraph('4.2.1. Arsitektur Sistem', style_name='Heading 2')
    text_arsitektur = make_paragraph(
        'Arsitektur sistem pendukung keputusan pemilihan santri berprestasi ini dirancang berbasis web dengan pendekatan client-server menggunakan arsitektur Model-View-Controller (MVC) pada framework Laravel. Pengguna (Guru/Musyrif dan Kepala Pesantren) mengakses sistem melalui peramban web (web browser). Permintaan dari pengguna diproses oleh server aplikasi Laravel untuk mengelola data master santri, pencatatan nilai akademik dan tahfidz, serta memproses algoritma Fuzzy-SAW untuk menghasilkan perankingan dan transparansi keputusan. Selain itu, server aplikasi terintegrasi dengan layanan WhatsApp Gateway pihak ketiga (Fonnte API) secara otomatis untuk mengirimkan notifikasi ringkasan tahfidz dan pengumuman santri berprestasi langsung ke nomor WhatsApp orang tua/wali santri.',
        style_name='Normal'
    )
    
    # 4.2.2. Use Case Diagram (indices 273..279)
    replace_text_in_element(elements[273], '3.9.1. Use Case Diagram', '4.2.2. Use Case Diagram')
    replace_text_in_element(elements[276], 'Gambar 3.1 Use Case Diagram Sistem Informasi PPTQMMQ Digital', 'Gambar 4.1 Use Case Diagram Sistem Informasi PPTQMMQ Digital')
    replace_text_in_element(elements[277], 'Tabel 3.7 Pemetaan Aktor dan Use Case Sistem', 'Tabel 4.5 Pemetaan Aktor dan Use Case Sistem')
    
    # 4.2.3. Activity Diagram (indices 280..300)
    replace_text_in_element(elements[280], '3.9.2 Activity Diagram', '4.2.3. Activity Diagram')
    replace_text_in_element(elements[284], 'Gambar 3.2 Activity Diagram Perhitungan SPK Fuzzy-SAW', 'Gambar 4.2 Activity Diagram Perhitungan SPK Fuzzy-SAW')
    replace_text_in_element(elements[285], 'Tabel 3.8 Skenario Aktivitas Perhitungan SPK Fuzzy-SAW', 'Tabel 4.6 Skenario Aktivitas Perhitungan SPK Fuzzy-SAW')
    
    replace_text_in_element(elements[290], 'Gambar 3.3 Activity Diagram Pencatatan dan Ringkasan Progres Hafalan', 'Gambar 4.3 Activity Diagram Pencatatan dan Ringkasan Progres Hafalan')
    replace_text_in_element(elements[293], 'Tabel 3.9 Skenario Pencatatan dan  Ringkasan Progres Hafalan', 'Tabel 4.7 Skenario Pencatatan dan Ringkasan Progres Hafalan')
    
    replace_text_in_element(elements[298], 'Gambar 3.4 Activity Diagram Pengiriman Notifikasi WhatsApp Gateway', 'Gambar 4.4 Activity Diagram Pengiriman Notifikasi WhatsApp Gateway')
    replace_text_in_element(elements[299], 'Tabel 3.10 Skenario Aktivitas Pengiriman Notifikasi WhatsApp Gateway', 'Tabel 4.8 Skenario Aktivitas Pengiriman Notifikasi WhatsApp Gateway')
    
    # 4.2.4. Rancangan Basis Data & ERD (indices 301..306)
    replace_text_in_element(elements[301], '3.9.3. Entity Relationship Diagram (ERD)', '4.2.4. Rancangan Basis Data')
    replace_text_in_element(elements[304], 'Gambar 3.5 Entity Relationship Diagram Sistem Informasi PPTQMMQ', 'Gambar 4.5 Entity Relationship Diagram Sistem Informasi PPTQMMQ')
    replace_text_in_element(elements[305], '3.9.4. Rancangan Basis Data', 'Struktur Rancangan Basis Data')
    
    # 4.2.5. Rancangan Antarmuka (indices 307..308)
    replace_text_in_element(elements[307], '3.9.5. Rancangan Antarmuka', '4.2.5. Rancangan Antarmuka')
    
    # 4.2.6. Pengujian Sistem (like Frankie 4.2.6)
    sub_pengujian = make_paragraph('4.2.6. Pengujian Sistem', style_name='Heading 2')
    replace_text_in_element(elements[314], 'Teknik Pengujian Sistem', '4.2.6. Pengujian Sistem')
    pengujian_text_1 = elements[315]
    pengujian_text_2 = elements[316]
    
    # Build final body
    new_body_elements = []
    
    # 1. Front matter & Bab 1 & Bab 2 & Bab 3 (3.1 to 3.7.3)
    new_body_elements.extend(elements[0:250])
    
    # 2. Bab 3 (3.7.4 & 3.7.5)
    new_body_elements.append(elements[250]) # Pengujian (Testing)
    new_body_elements.append(elements[251]) # text
    new_body_elements.append(elements[254]) # Review
    new_body_elements.append(elements[255]) # text
    
    # 3. Bab 3 (3.8 Instrumen, 3.9 Prosedur, 3.10 Alur Pengolahan, 3.11 Indikator)
    new_body_elements.extend(elements[317:325]) # 3.8 Instrumen (has Tabel 3.2)
    new_body_elements.extend(elements[325:336]) # 3.9 Prosedur (has Tabel 3.3)
    new_body_elements.extend(elements[309:314]) # 3.10 Alur Pengolahan (has Tabel 3.4)
    new_body_elements.extend(elements[336:344]) # 3.11 Indikator
    
    # 4. BAB IV. ANALISIS DAN PERANCANGAN SISTEM
    new_body_elements.append(bab4_heading)
    # 4.1 Analisis Kebutuhan Sistem
    new_body_elements.extend(elements[256:272])
    # 4.2 Perancangan Sistem
    new_body_elements.append(elements[272])
    # 4.2.1 Arsitektur Sistem
    new_body_elements.append(sub_arsitektur)
    new_body_elements.append(text_arsitektur)
    # 4.2.2 Use Case Diagram
    new_body_elements.extend(elements[273:280])
    # 4.2.3 Activity Diagram
    new_body_elements.extend(elements[280:301])
    # 4.2.4 Rancangan Basis Data & ERD
    new_body_elements.extend(elements[301:307])
    # 4.2.5 Rancangan Antarmuka
    new_body_elements.extend(elements[307:309])
    # 4.2.6 Pengujian Sistem
    new_body_elements.append(sub_pengujian)
    new_body_elements.append(pengujian_text_1)
    new_body_elements.append(pengujian_text_2)
    new_body_elements.append(testing_table_caption)
    new_body_elements.append(testing_table)
    
    # (BAB IV JADWAL PENELITIAN elements 344 to 349 are COMPLETELY EXCLUDED!)
    
    # 5. DAFTAR PUSTAKA & LAMPIRAN
    new_body_elements.extend(elements[350:])
    
    body.clear()
    for el in new_body_elements:
        body.append(el)
        
    # Update DAFTAR GAMBAR and DAFTAR TABEL in front matter elements
    # Let's inspect paragraphs 40 to 70 specifically
    for el in new_body_elements[:75]:
        t = ''.join(el.xpath('.//*[local-name()="t"]/text()'))
        if not t.strip():
            continue
        # Gambar
        if 'Gambar 3.1' in t:
            replace_text_in_element(el, 'Gambar 3.1', 'Gambar 4.1')
        elif 'Gambar 3.2' in t:
            replace_text_in_element(el, 'Gambar 3.2', 'Gambar 4.2')
        elif 'Gambar 3.3' in t:
            replace_text_in_element(el, 'Gambar 3.3', 'Gambar 4.3')
        elif 'Gambar 3.4' in t:
            replace_text_in_element(el, 'Gambar 3.4', 'Gambar 4.4')
        elif 'Gambar 3.5' in t:
            replace_text_in_element(el, 'Gambar 3.5', 'Gambar 4.5')
            
        # Tabel
        if 'Tabel 3.3' in t:
            replace_text_in_element(el, 'Tabel 3.3', 'Tabel 4.1')
        elif 'Tabel 3.4' in t:
            replace_text_in_element(el, 'Tabel 3.4', 'Tabel 4.2')
        elif 'Tabel 3.5' in t:
            replace_text_in_element(el, 'Tabel 3.5', 'Tabel 4.3')
        elif 'Tabel 3.6' in t:
            replace_text_in_element(el, 'Tabel 3.6', 'Tabel 4.4')
        elif 'Tabel 3.7' in t:
            replace_text_in_element(el, 'Tabel 3.7', 'Tabel 4.5')
        elif 'Tabel 3.8' in t:
            replace_text_in_element(el, 'Tabel 3.8', 'Tabel 4.6')
        elif 'Tabel 3.9' in t:
            replace_text_in_element(el, 'Tabel 3.9', 'Tabel 4.7')
        elif 'Tabel 3.10' in t:
            replace_text_in_element(el, 'Tabel 3.10', 'Tabel 4.8')
        elif 'Tabel 3.2' in t and 'Rencana Pengujian' in t:
            replace_text_in_element(el, 'Tabel 3.2', 'Tabel 4.9')
        elif 'Tabel 4.1 Tabel Jadwal Penelitian' in t:
            # Clear text
            for node in el.xpath('.//*[local-name()="t"]'):
                node.text = ''
            
    doc.save(out_path)
    print(f'Successfully built {out_path} with {len(doc._element.body)} elements!')

if __name__ == '__main__':
    main()
