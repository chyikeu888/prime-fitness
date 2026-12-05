/**
 * Prime Fitness — Google Sheets Two-Way Sync Bridge (Apps Script)
 *
 * Cara pasang di Google Sheets:
 * 1. Buka Spreadsheet -> Extensions -> Apps Script.
 * 2. Hapus kode default, tempel seluruh isi file ini.
 * 3. Isi CONFIG di bawah (LARAVEL_WEBHOOK_URL & SECRET).
 * 4. Klik Deploy -> New deployment -> Web app:
 *    - Execute as: Me
 *    - Who has access: Anyone
 *    Salin Web App URL ke halaman Admin -> Google Sheets di Prime Fitness.
 * 5. Untuk sinkronisasi otomatis saat edit langsung di Spreadsheet (Sheet -> Sistem):
 *    Buka menu Triggers (ikon jam) -> Add Trigger:
 *    - Function: onEditWebhook
 *    - Event source: From spreadsheet
 *    - Event type: On edit
 */

const CONFIG = {
  SHEET_NAME: 'DAFTAR',
  HEADER_ROW: 3,
  SECRET: 'primefitness-sheets-secret',
  // Contoh: 'https://domain-anda.com/webhooks/google-sheets' (untuk local dev bisa pakai ngrok / cloudflared tunnel)
  LARAVEL_WEBHOOK_URL: 'http://localhost/webhooks/google-sheets',
};

function jsonOut(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function getTargetSheet(sheetName) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  return ss.getSheetByName(sheetName || CONFIG.SHEET_NAME) || ss.getSheets()[0];
}

function formatDateCell(val) {
  if (!val) return '';
  if (val instanceof Date) {
    return (val.getMonth() + 1) + '/' + val.getDate() + '/' + val.getFullYear();
  }
  return String(val).trim();
}

function doGet(e) {
  const params = (e && e.parameter) || {};
  if ((params.secret || '') !== CONFIG.SECRET) {
    return jsonOut({ ok: false, error: 'Unauthorized secret' });
  }

  const sheet = getTargetSheet(params.sheet_name);
  const headerRow = Number(params.header_row || CONFIG.HEADER_ROW);
  const lastRow = sheet.getLastRow();
  const rows = [];

  if (lastRow > headerRow) {
    const values = sheet.getRange(headerRow + 1, 1, lastRow - headerRow, 6).getDisplayValues();
    for (let i = 0; i < values.length; i++) {
      const r = values[i];
      rows.push({
        row_number: headerRow + 1 + i,
        full_name: String(r[0] || '').trim(),
        no_member: String(r[1] || '').trim(),
        tanggal_aktif: String(r[2] || '').trim(),
        keterangan: String(r[3] || '').trim(),
        masa_aktif: String(r[4] || '').trim(),
        phone: String(r[5] || '').trim(),
      });
    }
  }

  return jsonOut({ ok: true, rows: rows });
}

function doPost(e) {
  let payload = {};
  try {
    payload = JSON.parse((e && e.postData && e.postData.contents) || '{}');
  } catch (err) {
    return jsonOut({ ok: false, error: 'Invalid JSON payload' });
  }

  if ((payload.secret || '') !== CONFIG.SECRET) {
    return jsonOut({ ok: false, error: 'Unauthorized secret' });
  }

  const action = payload.action || '';
  const sheet = getTargetSheet(payload.sheet_name);
  const headerRow = Number(payload.header_row || CONFIG.HEADER_ROW);

  if (action === 'ping') {
    return jsonOut({
      ok: true,
      message: 'Apps Script terhubung ke sheet "' + sheet.getName() + '" (' + sheet.getLastRow() + ' baris).',
    });
  }

  if (action === 'upsert') {
    const res = upsertSingleRow(sheet, headerRow, payload.row || {});
    return jsonOut(Object.assign({ ok: true }, res));
  }

  if (action === 'upsert_batch') {
    const lock = LockService.getScriptLock();
    lock.waitLock(25000);
    try {
      const items = payload.rows || [];
      const results = [];
      for (let i = 0; i < items.length; i++) {
        results.push(upsertSingleRow(sheet, headerRow, items[i]));
      }
      return jsonOut({ ok: true, results: results });
    } finally {
      lock.releaseLock();
    }
  }

  if (action === 'delete') {
    const rowNum = findRowForMember(sheet, headerRow, payload.sheet_row, payload.sheet_member_no);
    if (rowNum) {
      sheet.getRange(rowNum, 1).setValue('');
      sheet.getRange(rowNum, 3).setValue('');
      sheet.getRange(rowNum, 6).setValue('');
    }
    return jsonOut({ ok: true, sheet_row: rowNum });
  }

  return jsonOut({ ok: false, error: 'Unknown action: ' + action });
}

function findRowForMember(sheet, headerRow, sheetRow, sheetMemberNo) {
  const lastRow = sheet.getLastRow();
  if (sheetRow && Number(sheetRow) > headerRow && Number(sheetRow) <= lastRow) {
    const existingNo = String(sheet.getRange(Number(sheetRow), 2).getDisplayValue() || '').trim();
    if (!sheetMemberNo || existingNo === '' || existingNo === String(sheetMemberNo).trim()) {
      return Number(sheetRow);
    }
  }

  if (sheetMemberNo !== undefined && sheetMemberNo !== null && String(sheetMemberNo).trim() !== '') {
    const targetNo = String(sheetMemberNo).trim();
    if (lastRow > headerRow) {
      const colB = sheet.getRange(headerRow + 1, 2, lastRow - headerRow, 1).getDisplayValues();
      for (let i = 0; i < colB.length; i++) {
        if (String(colB[i][0] || '').trim() === targetNo) {
          return headerRow + 1 + i;
        }
      }
    }
  }

  return null;
}

function upsertSingleRow(sheet, headerRow, rowData) {
  const lastRow = sheet.getLastRow();
  let targetRow = findRowForMember(sheet, headerRow, rowData.sheet_row, rowData.sheet_member_no);
  let targetNo = rowData.sheet_member_no !== undefined && rowData.sheet_member_no !== null
    ? String(rowData.sheet_member_no).trim()
    : '';
  let isNewSlot = false;

  if (!targetRow && rowData.auto_assign_no) {
    let maxNum = 0;
    if (lastRow > headerRow) {
      const vals = sheet.getRange(headerRow + 1, 1, lastRow - headerRow, 2).getDisplayValues();
      for (let i = 0; i < vals.length; i++) {
        const nameVal = String(vals[i][0] || '').trim();
        const noVal = String(vals[i][1] || '').trim();
        if (/^\d+$/.test(noVal)) {
          maxNum = Math.max(maxNum, Number(noVal));
        }
        if (nameVal === '' && noVal !== '' && !targetRow) {
          targetRow = headerRow + 1 + i;
          targetNo = noVal;
          isNewSlot = true;
        }
      }
    }
    if (!targetRow) {
      targetRow = Math.max(lastRow, headerRow) + 1;
      targetNo = String(maxNum + 1).padStart(3, '0');
      isNewSlot = true;
    }
  } else if (!targetRow) {
    targetRow = Math.max(lastRow, headerRow) + 1;
    isNewSlot = true;
  }

  if (targetNo === '') {
    targetNo = String(rowData.member_code || '').trim();
  }

  sheet.getRange(targetRow, 1).setValue(rowData.full_name || '');
  sheet.getRange(targetRow, 2).setNumberFormat('@').setValue(targetNo);

  const tgl = String(rowData.tanggal_aktif || '').trim();
  if (tgl !== '') {
    sheet.getRange(targetRow, 3).setValue(tgl);
  } else {
    sheet.getRange(targetRow, 3).setValue('');
  }

  // Pastikan formula KETERANGAN & MASA AKTIF ada jika baris baru
  if (isNewSlot) {
    const ketFormula = sheet.getRange(targetRow, 4).getFormula();
    const masaFormula = sheet.getRange(targetRow, 5).getFormula();
    if (!ketFormula) {
      sheet.getRange(targetRow, 4).setFormula('=IF(C' + targetRow + '="","",IF(C' + targetRow + '>=TODAY(),"Aktif","Expired"))');
    }
    if (!masaFormula) {
      sheet.getRange(targetRow, 5).setFormula('=IF(C' + targetRow + '="","",C' + targetRow + '-TODAY())');
    }
  }

  sheet.getRange(targetRow, 6).setNumberFormat('@').setValue(rowData.phone || '');

  return {
    member_id: rowData.member_id || null,
    sheet_row: targetRow,
    sheet_member_no: targetNo,
  };
}

/**
 * Installable Trigger: On Edit (Sheet -> Sistem Laravel)
 */
function onEditWebhook(e) {
  if (!e || !e.range || !CONFIG.LARAVEL_WEBHOOK_URL) return;
  const sheet = e.range.getSheet();
  if (sheet.getName() !== CONFIG.SHEET_NAME) return;

  const rowNum = e.range.getRow();
  if (rowNum <= CONFIG.HEADER_ROW) return;

  const colStart = e.range.getColumn();
  if (colStart > 6) return;

  const vals = sheet.getRange(rowNum, 1, 1, 6).getDisplayValues()[0];
  const fullName = String(vals[0] || '').trim();
  const noMember = String(vals[1] || '').trim();

  const payload = {
    secret: CONFIG.SECRET,
    action: fullName === '' ? 'delete' : 'upsert',
    row: {
      row_number: rowNum,
      full_name: fullName,
      no_member: noMember,
      tanggal_aktif: String(vals[2] || '').trim(),
      phone: String(vals[5] || '').trim(),
    },
  };

  UrlFetchApp.fetch(CONFIG.LARAVEL_WEBHOOK_URL, {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-Webhook-Secret': CONFIG.SECRET },
    payload: JSON.stringify(payload),
    muteHttpExceptions: true,
  });
}
