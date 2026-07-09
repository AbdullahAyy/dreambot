// Seçenek listesinde "Diğer" ile başlayan bir metin (ör. "Diğer (Kendiniz girin)"),
// ziyaretçinin serbest metin girebileceği bir seçenek olarak kabul edilir —
// ayrı bir şema/alan gerekmiyor, editördeki seçenek metni bu kuralla eşleşiyorsa yeterli.
export function isOtherOption(optionText) {
  return optionText.trim().toLocaleLowerCase('tr').startsWith('diğer')
}
