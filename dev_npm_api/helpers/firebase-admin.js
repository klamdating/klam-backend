var path = require("path");
var admin = require("firebase-admin");
var serviceAccount = require(path.resolve(__dirname, "..", "configs", "firebase-admin-sdk"));
 admin.initializeApp({
	credential: admin.credential.cert(serviceAccount),
});
const sendNotification = async (messages) => {

	if (messages.length) {
		try {
			const sendNoti = await admin.messaging().sendEach(messages);
			if (sendNoti.failureCount) {
				console.log("Notification failureCount: ", sendNoti.failureCount, JSON.stringify(sendNoti, null, 2));
			} else {
				console.log("Notification successCount: ", sendNoti.successCount, JSON.stringify(sendNoti, null, 2));
			}
		} catch (e) {
			//console.log(e);
		}
	} else {
		//console.log(messages);
	}
};
const sendMulticast = async (messageTo) => {
	//console.log(messageTo);
	try {
		const sendNoti = await admin.messaging().sendMulticast(messageTo);
		if (sendNoti.failureCount) {
			console.log("Notification send failureCount: ", sendNoti.failureCount, JSON.stringify(sendNoti));
		} else {
			console.log("Notification send successCount: ", sendNoti.successCount, sendNoti);
		}
	} catch (e) {
		console.log(e);
	}
};
module.exports.sendNotification = sendNotification;
module.exports.sendMulticast = sendMulticast;
