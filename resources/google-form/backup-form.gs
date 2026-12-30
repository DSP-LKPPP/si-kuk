/**
 * Membuat Google Form cadangan kuesioner beserta spreadsheet jawabannya.
 * Klik Run, izinkan akses, lalu buka tautan yang muncul di Execution log.
 *
 * Jangan ubah judul pertanyaan di Google Form karena judul itu dipakai saat jawabannya diimport.
 */
function buatGoogleForm() {
  const data = __FORM__;
  const form = FormApp.create(data.title, true);
  form.setDescription(data.description);
  form.setProgressBar(true);
  form.setCollectEmail(false);
  try {
    // Akun kantor membatasi pengisi ke organisasinya sendiri; peserta berasal dari luar.
    form.setRequireLogin(false);
  } catch (error) {
    // Akun Gmail biasa tidak punya batasan ini.
  }

  data.identity.forEach((question) => addQuestion(form, question));

  const items = {};
  const pages = data.sections.map((section) => {
    const page = form.addPageBreakItem().setTitle(section.title);
    if (section.description) {
      page.setHelpText(section.description);
    }
    section.questions.forEach((question) => {
      items[question.key] = addQuestion(form, question);
    });
    return page;
  });

  const issuePage = form.addPageBreakItem().setTitle('Kendala ujian');
  const issue = form.addMultipleChoiceItem().setTitle(data.issue.title).setRequired(true);
  const detailPage = form.addPageBreakItem().setTitle('Detail kendala');
  data.issue.details.forEach((question) => addQuestion(form, question));
  issue.setChoices([
    issue.createChoice('Tidak', FormApp.PageNavigationType.SUBMIT),
    issue.createChoice('Ya', detailPage),
  ]);

  // Bagian bersyarat hanya dibuka oleh jawaban tertentu; jawaban lain melompatinya.
  data.sections.forEach((section, index) => {
    if (!section.branch) {
      return;
    }
    const source = items[section.branch.key];
    const nextPage = pages[index + 1] || issuePage;
    source.setChoices(section.branch.options.map((option) =>
      source.createChoice(option, option === section.branch.answer ? pages[index] : nextPage)));
  });

  const spreadsheet = SpreadsheetApp.create(data.title + ' (Jawaban)');
  spreadsheet.setSpreadsheetLocale('in_ID');
  spreadsheet.setSpreadsheetTimeZone('Asia/Jakarta');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, spreadsheet.getId());
  tidySpreadsheet(spreadsheet.getId());

  Logger.log('Tautan untuk responden : ' + form.getPublishedUrl());
  Logger.log('Ubah Google Form       : ' + form.getEditUrl());
  Logger.log('Spreadsheet jawaban    : ' + spreadsheet.getUrl());
}

/** Sisakan sheet jawaban saja dan simpan NIK sebagai teks agar angkanya tidak dibulatkan. */
function tidySpreadsheet(id) {
  try {
    SpreadsheetApp.flush();
    const spreadsheet = SpreadsheetApp.openById(id);
    const sheets = spreadsheet.getSheets();
    const answers = sheets.filter((sheet) => sheet.getFormUrl());
    if (!answers.length) {
      return;
    }
    answers[0].getRange('B:B').setNumberFormat('@');
    sheets.filter((sheet) => !sheet.getFormUrl()).forEach((sheet) => spreadsheet.deleteSheet(sheet));
  } catch (error) {
    Logger.log('Spreadsheet belum dirapikan, tetapi tetap bisa dipakai: ' + error);
  }
}

function addQuestion(form, question) {
  const item = createItem(form, question);
  item.setTitle(question.title).setRequired(question.required);
  if (question.help) {
    item.setHelpText(question.help);
  }
  return item;
}

function createItem(form, question) {
  switch (question.type) {
    case 'textarea':
      return form.addParagraphTextItem();
    case 'number':
      return form.addTextItem().setValidation(FormApp.createTextValidation().requireNumber().build());
    case 'radio':
      return form.addMultipleChoiceItem().setChoiceValues(question.options).showOtherOption(question.other);
    case 'select':
      return form.addListItem().setChoiceValues(question.options);
    case 'checkbox':
      return form.addCheckboxItem().setChoiceValues(question.options).showOtherOption(question.other);
    case 'scale':
      return form.addScaleItem().setBounds(question.min, question.max).setLabels(question.minLabel, question.maxLabel);
    case 'grid':
      return form.addGridItem().setRows(question.rows).setColumns(question.columns);
    case 'checkbox_grid':
      return form.addCheckboxGridItem().setRows(question.rows).setColumns(question.columns);
    case 'date':
      return form.addDateItem();
    case 'time':
      return form.addTimeItem();
    default:
      return form.addTextItem();
  }
}
