const { sequelize } = require("./../models/index");
const { QueryTypes } = require("sequelize");
const { sendNotification } = require("./../helpers/firebase-admin");
const { writeLog } = require("./../helpers/helper");

module.exports = {
  sendInvite: async (req) => {
    try {
      const user_id = req?.id;
      const today = new Date();
      let data = req?.data;
      let profile_id = data?.profile_id;
      let invitation_time = data?.invitation_time;
      let action = "";
      let userId1 = 0;
      let userId2 = 0;
      if (user_id < profile_id) {
        userId1 = user_id;
        userId2 = profile_id;
      } else {
        userId1 = profile_id;
        userId2 = user_id;
      }

      const subscriptionQuery = `
  SELECT * FROM user_subscriptions 
  WHERE user_id = :userId 
  ORDER BY id DESC 
  LIMIT 1
`;

const subscription = await sequelize.query(subscriptionQuery, {
  type: QueryTypes.SELECT,
  replacements: { userId: user_id }
});

const currentSubscription = subscription[0]; 
// 2. Get the subscription plan
let subscriptionPlan = null;
if (currentSubscription) {
  const planQuery = `SELECT * FROM subscription_plans WHERE id = :planId LIMIT 1`;
  const planResult = await sequelize.query(planQuery, {
    type: QueryTypes.SELECT,
    replacements: { planId: currentSubscription.plan_id }
  });
  subscriptionPlan = planResult[0];
}

// 3. Determine the start date
let startDate = today;
if (currentSubscription) {
  const expiryDate = new Date(currentSubscription.expiry);
  startDate = expiryDate < today ? expiryDate : today;
}

// 4. Count invitations
const invitationCountQuery = `
  SELECT COUNT(*) AS count FROM (
    SELECT DISTINCT 
      LEAST(from_id, to_id) AS user1, 
      GREATEST(from_id, to_id) AS user2
    FROM invitations
    WHERE (
      from_id = :userId OR to_id = :userId
    )
    AND invited_by IS NOT NULL
    AND status = 0
  ) AS unique_invitations;
`;

const invitationResult = await sequelize.query(invitationCountQuery, {
  type: QueryTypes.SELECT,
  replacements: {
    userId: user_id
  }
});

console.log('sendInvite User Id ====>',profile_id);
const invitationCount = parseInt(invitationResult[0]?.count || 0);

// 5. Check limit and respond if necessary
if (
  invitationCount &&
  invitationCount >= (subscriptionPlan?.date_arrange_at_a_time || 0)
) {

  return {
    status: false,
    message: `In this subscription plan you can arrange date up to ${subscriptionPlan.date_arrange_at_a_time} profiles. Subscribe to Premium Plan just now for unlimited access.`,
    data: { action: "inviteSent", inviteStatus: 4 },
  };

}

      let checkInactiveUser =
        "SELECT status FROM users WHERE id = '" + profile_id + "'";
      await writeLog(checkInactiveUser);
      let checkInactiveUserResult = await sequelize.query(checkInactiveUser, {
        type: QueryTypes.SELECT,
      });

      if (
        checkInactiveUserResult.length > 0 &&
        checkInactiveUserResult[0].status != 1
      ) {
        return {
          status: true,
          message: "The Profile Id is Inactive.",
          data: {},
        };
      }

      let sql =
        "SELECT * FROM user_blocks WHERE (user_id ='" +
        user_id +
        "' AND block_user_id = '" +
        profile_id +
        "') or (user_id ='" +
        profile_id +
        "' AND block_user_id = '" +
        user_id +
        "')";
      await writeLog(sql);
      let alreadyExists = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });

      if (alreadyExists.length == 1) {
        return {
          status: true,
          message: "Request can't be process at this time.",
          data: { action: "receiverBlocked", inviteStatus: 4 },
        };
      }

      let sqlInvite = `
      SELECT * FROM invitations 
      WHERE (
        (from_id = :userId AND to_id = :profileId) 
        OR 
        (to_id = :userId AND from_id = :profileId)
      ) 
      AND status = 0 
      AND invited_by IS NOT NULL
    `;
    
    await writeLog(sqlInvite);
    
    let alreadyExistsInvite = await sequelize.query(sqlInvite, {
      type: QueryTypes.SELECT,
      replacements: {
        userId: user_id,
        profileId: profile_id,
      },
    });
    
    if (alreadyExistsInvite.length > 0) {
      return {
        status: false,
        message: "You cannot proceed with this request as the invitation already exists and is pending.",
        data: { action: "inviteSent", inviteStatus: 4 },
      };
    }
    
      sql =
        "SELECT * FROM invitations WHERE user_id_1 ='" +
        userId1 +
        "' AND user_id_2 = '" +
        userId2 +  "' AND invitation_time = '" +
        invitation_time + 
        "'";
      await writeLog(sql);
      alreadyExists = await sequelize.query(sql, { type: QueryTypes.SELECT });

      if (alreadyExists.length == 0) {
        let sql =
        "INSERT INTO `invitations` (`user_id_1`, `user_id_2`, `from_id`, `to_id`, `status`, `invitation_time`, `created_at`, `updated_at`, `invited_by`) VALUES ( '" +
        userId1 +
        "', '" +
        userId2 +
        "', '" +
        user_id +
        "', '" +
        profile_id +
        "', '0', '" +
        invitation_time +
        "', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP,'" +
        user_id + // invited_by field is now set to user_id
        "'); ";
      
        await writeLog(sql);
        let result = await sequelize.query(sql, { type: QueryTypes.INSERT });
        action = "inviteSent";
      } else if (alreadyExists[0]?.status == 1) {
        let sql =
          "UPDATE `invitations` SET `status` = '0',`from_id` = '" +
          user_id +
          "',`to_id` = '" +
          profile_id +
          "' WHERE `invitations`.`id` = '" +
          alreadyExists[0]?.id +
          "'; ";
        await writeLog(sql);
        await sequelize.query(sql);
        action = "inviteSent";
      } else {
        action = "inviteExists";
      }
     
      const sqlAlready =
            "SELECT id, status,invitation_time FROM invitations WHERE user_id_1 = '" +
          userId1 +
          "' AND user_id_2 = '" +
          userId2 +
          "' AND invitation_time = '" +
          invitation_time + 
          "'";
      await writeLog(sqlAlready);
      let alreadyExistsNew = await sequelize.query(sqlAlready, {
        type: QueryTypes.SELECT,
      });

      sql =
      "SELECT i.id,i.status,i.from_id,i.to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `invitations` i left join users receiver on (receiver.id=i.to_id) left join users sender on (sender.id=i.from_id) WHERE i.id = " +
      alreadyExistsNew[0]["id"] +
      " ;";
    await writeLog(sql);
    const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
    let reArrangeResult = [];
    if (results?.length > 0) {
      reArrangeResult = await combineProfilePic(results, "from_id", "to_id");
    }

    const actionType  = 'has sent a schedule date invitation';

    const title = `${reArrangeResult[0].senderFullName || "User"} ${actionType}`;
    const body = `${reArrangeResult[0].senderFullName || "User"} ${actionType || "Action Needed"} - Please take action!`;
    
    constType='ScheduleDate';
    const sqlInsertMessage =
      "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
      reArrangeResult[0].to_id +
      "','" +
      body +
      "', '" +
      constType +
      "', '" +
      title +
      "',  CURRENT_TIMESTAMP,'" +
      user_id +
      "');";
    await writeLog(sqlInsertMessage);
    await sequelize.query(sqlInsertMessage);
    return {
      status: true,
      message: `success`,
      data: {
        inviteStatus: alreadyExistsNew[0]["status"],
        invitation_time: alreadyExistsNew[0]["invitation_time"],
        inviteId: alreadyExistsNew[0]["id"],
        from_id: user_id,
        to_id: profile_id,
      },
      messages: reArrangeResult,
    };


    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },
  inviteAction: async (req) => {
    try {
      let data = req?.data;
      let invitationId = data?.invitationId;
      let type = data?.type;

      sql =
        "select * from `invitations` WHERE `invitations`.`id` = '" +
        invitationId +
        "'; ";
      await writeLog(sql);
      const resultInvite = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });


console.log('inviteAction resultInvite=====>',data);
      if(type==1){
          let sql =
          "INSERT INTO `invitations` (`user_id_1`, `user_id_2`, `from_id`, `to_id`, `status`, `created_at`, `updated_at`) VALUES ( '" +
          resultInvite[0].from_id +
          "', '" +
          resultInvite[0].to_id +
          "', '" +
          resultInvite[0].from_id +
          "', '" +
          resultInvite[0].to_id +
          "', '0', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP); ";
        
          await writeLog(sql);
        await sequelize.query(sql, { type: QueryTypes.INSERT });

        let sqlInsert =
        "UPDATE `invitations` SET `status` = '" +
        type +
        "' WHERE `invitations`.`id` = '" +
        invitationId +
        "'; ";
      await writeLog(sqlInsert);
      await sequelize.query(sqlInsert);

        }

        if(type==2){

                //   let sqlUpdateInvitation =
                //   "UPDATE `invitations` SET `status` = 2 WHERE `invitations`.`id` = '" +
                //   invitationId +
                //   "';";
                
                
                // await writeLog(sqlUpdateInvitation);
                
                // await sequelize.query(sqlUpdateInvitation);

                 let sqlUpdateInvitation =
                "UPDATE `invitations` SET `status` = 2 WHERE `invitations`.`id` = '" +
                invitationId +
                "';";
                await writeLog(sqlUpdateInvitation);
                await sequelize.query(sqlUpdateInvitation);

                // ⏰ Time difference check for 15-minute logic
                const invitationTime = new Date(resultInvite[0].invitation_time);
                    const fifteenMinutesAfter = new Date(invitationTime.getTime() +15 * 60 * 1000);


                const now = new Date();
                const diffMs = fifteenMinutesAfter - invitationTime;
                const diffMinutes = diffMs / (1000 * 60);
      

                //if (diffMinutes < 15) {
                  // const updateLastMessageSql = `
                  //   UPDATE invitations
                  //   SET last_message_from = '${resultInvite[0].from_id}', 
                  //       last_message_to = '${resultInvite[0].to_id}'
                  //   WHERE id = '${invitationId}';
                  // `;
                  // await writeLog(updateLastMessageSql);
                  // await sequelize.query(updateLastMessageSql);


                let deleteSql =
                      "DELETE FROM invitations WHERE status = 0 AND ((from_id = '" +
                      resultInvite[0].from_id +
                      "' AND to_id = '" +
                      resultInvite[0].to_id +
                      "') OR (to_id = '" +
                      resultInvite[0].from_id +
                      "' AND from_id = '" +
                      resultInvite[0].to_id +
                      "'))";

                    await writeLog(deleteSql);

                    await sequelize.query(deleteSql, {
                      type: QueryTypes.DELETE,
                    });
                
                  //}
        }
        

      // code start to handle sendNotifications

      sql =
        "SELECT i.id,i.status,i.from_id,i.to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `invitations` i left join users receiver on (receiver.id=i.to_id) left join users sender on (sender.id=i.from_id) WHERE i.id = " +
        invitationId +
        " ;";
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(results, "from_id", "to_id");
      }
      if(type==2){
        const actionType  = type == 1 ? 'Rejected':'Accepted';
        const title = `Invitation ${actionType}`;
        const body = `${reArrangeResult[0].receiverFullName} ${actionType} your invitation!`;
        const bodySender = `${reArrangeResult[0].senderFullName} ${actionType} your invitation!`;
        constType='InvitationAction';
        constTypeVirtual='Virtualmeetcreated';
        const sqlInsertMessage =
          "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
          resultInvite[0].from_id +
          "','" +
          body +
          "', '" +
          constType +
          "', '" +
          title +
          "',  CURRENT_TIMESTAMP,'" +
          invitationId +
          "');";
        await writeLog(sqlInsertMessage);
        await sequelize.query(sqlInsertMessage);
      //   const sqlInsertNotification =
      //   "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
      //   resultInvite[0].to_id +
      //   "','" +
      //   bodySender +
      //   "', '" +
      //   constType +
      //   "', '" +
      //   title +
      //   "',  CURRENT_TIMESTAMP,'" +
      //   invitationId +
      //   "');";
      // await writeLog(sqlInsertNotification);
      // await sequelize.query(sqlInsertNotification);

      const titleVirtual = 'Virtual meeting created';
      const bodyVirtiual = `Virtual meeting has been created with ${reArrangeResult[0].receiverFullName} ${actionType} !`;
      const bodyVirtiualSender = `Virtual meeting has been created with ${reArrangeResult[0].senderFullName} ${actionType} !`;

        const sqlInsertNotificationVirtutal =
        "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
        resultInvite[0].to_id +
        "','" +
        bodyVirtiualSender +
        "', '" +
        constTypeVirtual +
        "', '" +
        titleVirtual +
        "',  CURRENT_TIMESTAMP,'" +
        invitationId +
        "');";
      await writeLog(sqlInsertNotificationVirtutal);
      await sequelize.query(sqlInsertNotificationVirtutal);

      const sqlInsertVirtual =
      "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
      resultInvite[0].from_id +
      "','" +
      bodyVirtiual +
      "', '" +
      constTypeVirtual +
      "', '" +
      titleVirtual +
      "',  CURRENT_TIMESTAMP,'" +
      invitationId +
      "');";
    await writeLog(sqlInsertVirtual);
    await sequelize.query(sqlInsertVirtual);

      }else{
        const actionType  = type == 1 ? 'Rejected':'Accepted';
        const title = `Invitation ${actionType}`;
        const body = `${reArrangeResult[0].receiverFullName} ${actionType} your invitation!`;
        
        constType='InvitationAction';
        const sqlInsertMessage =
          "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
          reArrangeResult[0].from_id +
          "','" +
          body +
          "', '" +
          constType +
          "', '" +
          title +
          "',  CURRENT_TIMESTAMP,'" +
          invitationId +
          "');";
        await writeLog(sqlInsertMessage);
        await sequelize.query(sqlInsertMessage);
      
      }
      return {
        status: true,
        message: `success`,
        data: {
          from_id: resultInvite[0].from_id,
          to_id: resultInvite[0].to_id,
        },
        messages: reArrangeResult,
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },
  
  inviteHistory: async (req) => {
    try {
      const fromId = req?.from_id;
      const toId = req?.to_id;
      if (!fromId || !toId || isNaN(fromId) || isNaN(toId)) {
        return {
          success: false,
          message: "Invalid or missing from_id or to_id",
          data: [],
        };
      }
      const sql = `
       SELECT * FROM invitations  
      WHERE 
        (
          (from_id = ? AND to_id = ?) 
          OR 
          (from_id = ? AND to_id = ?)
        )
        AND invited_by IS NOT NULL
      ORDER BY id ASC
      `;
      const values = [fromId, toId, toId, fromId];
      const results = await sequelize.query(sql, {
        replacements: values,
        type: sequelize.QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      if (results.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "from_id",
          "to_id"
        );
      }
      return {
        status: true,
        message: `success`,
        data: {
          list: reArrangeResult,
        },
      };
    } catch (error) {
      console.log(error);
      return {
        success: false,
        message: error?.message || "Something went wrong",
        data: [],
      };
    }
  },

  personalQuestionHistory: async (req) => {
    try {
      const fromId = req?.from_id;
      if (!fromId || isNaN(fromId)) {
        return {
          success: false,
          message: "Invalid or missing from_id",
          data: [],
        };
      }
      const sql = `SELECT * FROM user_questions  
                        WHERE (user_id = ?) 
                        ORDER BY id ASC`;
      const values = [fromId];
      const results = await sequelize.query(sql, {
        replacements: values,
        type: sequelize.QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      return {
        status: true,
        message: `success`,
        data: {
          list: results,
        },
      };
    } catch (error) {
      console.log(error);
      return {
        success: false,
        message: error?.message || "Something went wrong",
        data: [],
      };
    }
  },

  setMessagesAsRead: async (req) => {
    try {
      let data = req?.data;
      let invitationId = data?.invitationId;
      let to = data?.to;

      let sql =
        "UPDATE `messages` SET `read_status` = 1 WHERE block_id = '' and `messages`.`invitation_id` = '" +
        invitationId +
        "' and `messages`.`user_id` = '" +
        to +
        "'; ";
      await writeLog(sql);
      await sequelize.query(sql);

      sql =
        "UPDATE `invitations` SET `read_status` = 1 where `invitations`.`id` = '" +
        invitationId +
        "' and last_message_from ='" +
        to +
        "'; ";
      await writeLog(sql);
      await sequelize.query(sql);

      sql =
        "select * from `invitations` WHERE `invitations`.`id` = '" +
        invitationId +
        "'; ";
      await writeLog(sql);
      const result = await sequelize.query(sql, { type: QueryTypes.SELECT });
      return {
        status: true,
        message: `success`,
        data: { from_id: result[0]?.from_id, to_id: to },
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },

  setCoachMessagesAsRead: async (req) => {
    try {
      let data = req?.data;
      let invitationId = data?.invitationId;
      let to = data?.to;

      let sql =
        "UPDATE `coach_messages` SET `read_status` = 1 WHERE block_id = '' and `coach_messages`.`invitation_id` = '" +
        invitationId +
        "' and `coach_messages`.`user_id` = '" +
        to +
        "'; ";
      await writeLog(sql);
      await sequelize.query(sql);

      sql =
        "UPDATE `coach_invitations` SET `read_status` = 1 where `coach_invitations`.`id` = '" +
        invitationId +
        "' and last_message_from ='" +
        to +
        "'; ";
      await writeLog(sql);
      await sequelize.query(sql);

      sql =
        "select * from `coach_invitations` WHERE `coach_invitations`.`id` = '" +
        invitationId +
        "'; ";
      await writeLog(sql);
      const result = await sequelize.query(sql, { type: QueryTypes.SELECT });
      return {
        status: true,
        message: `success`,
        data: { from_id: result[0]?.from_id, to_id: to },
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },
  invitationList: async (req) => {
    try {
      const user_id = req?.id;
      const type = req?.data?.type;
      let sql = "";
      if (type == "Invitation") {
        if (req?.data?.latitude == "" || req?.data?.latitude == undefined) {
          req.data.latitude = 0;
        }
        if (req?.data?.longitude == "" || req?.data?.longitude == undefined) {
          req.data.longitude = 0;
        }
        let haversine =
          "(6371 * acos(cos(radians(" +
          req?.data?.latitude +
          ")) * cos(radians(f.latitude))* cos(radians(f.longitude)- radians(" +
          req?.data?.longitude +
          "))  + sin(radians(" +
          req?.data?.latitude +
          "))* sin(radians(f.latitude))))";

          sql =`SELECT 
    i.status AS inviteStatus,
    i.invitation_time AS invitation_time,
    f.is_verified,
    ${haversine} AS Km,
    TIMESTAMPDIFF(YEAR, f.dob, CURDATE()) AS age,
    na.name AS nationalityWithInterest,
    i.read_status,
    i.last_message_from,
    i.last_message_to,
    i.invited_by,
    i.id,
    i.from_id,
    i.to_id,

    -- From user (sender) details
    f.full_name AS fromFullName,
    f.status AS fromStatus,
    f.image AS fromImage,

    -- To user (receiver) details
    t.full_name AS toFullName,
    t.status AS toStatus,
    t.image AS toImage,

    -- Other user's name/image depending on who is login user (optional if needed separately)
    CASE 
        WHEN i.from_id = '${user_id}' THEN t.full_name
        ELSE f.full_name
    END AS otherFullName,

    CASE 
        WHEN i.from_id = '${user_id}' THEN t.image
        ELSE f.image
    END AS otherImage,

    i.last_message,
    i.last_message_time,
    i.last_message_type
FROM invitations AS i
LEFT JOIN users AS f ON f.id = i.from_id
LEFT JOIN users AS t ON t.id = i.to_id
LEFT JOIN nationalities AS na ON na.id = f.nationality_with_interest
WHERE f.status = 1
  AND t.status = 1
  AND (i.to_id = '${user_id}' OR i.from_id = '${user_id}')
  AND i.status = '0'
  AND i.id IN (
      SELECT MAX(inner_i.id)
      FROM invitations AS inner_i
      WHERE (inner_i.to_id = '${user_id}' OR inner_i.from_id = '${user_id}')
        AND inner_i.status = '0'
      GROUP BY 
        CASE 
            WHEN inner_i.from_id = '${user_id}' THEN inner_i.to_id
            ELSE inner_i.from_id
        END
  )
ORDER BY i.last_message_time DESC;
`;

      }else if (type == "coachInvitation") {
     sql =  `SELECT i.status as inviteStatus,
  (select count(*) from coach_messages where coach_messages.invitation_id = i.id and block_id ='' and read_status=0 and (other_user_id ='${user_id}') ) as totalUnread,
  i.read_status,
  i.deleted_id,
  i.last_message_from,
  i.last_message_to,
  i.id,
  i.from_id as from_id,
  i.to_id,
  f.full_name as fromFullName,
  f.status as fromStatus,
  f.image as fromImage,
  t.full_name as toFullName,
  t.status as toStatus,
  t.image as toImage,
  CASE 
    WHEN i.last_message_from = '${user_id}' THEN t.full_name
    ELSE f.full_name
  END AS otherFullName,
  CASE 
    WHEN i.last_message_from = '${user_id}' THEN t.image
    ELSE f.image
  END AS otherImage,
  i.last_message,
  i.last_message_time,
  i.last_message_type
FROM coach_invitations as i
LEFT JOIN users as f on (f.id=i.last_message_from)
LEFT JOIN users as t on (t.id =i.last_message_to)
WHERE f.status=1 and t.status =1 and ((from_id ='${user_id}')  or (to_id ='${user_id}' and i.status=2))
order by i.updated_at desc`;
      }else if (type == "coachMessages") {
         sql = `
SELECT 
    i.status as inviteStatus, 
    i.invitation_time as invitation_time, 
    (
        SELECT COUNT(*) 
        FROM coach_messages 
        WHERE coach_messages.invitation_id = i.id 
          AND block_id = '' 
          AND read_status = 0 
          AND other_user_id = '` + user_id + `'
    ) AS totalUnread, 
    i.read_status, 
    i.deleted_id, 
    i.last_message_from, 
    i.last_message_to, 
    i.id, 
    i.from_id as from_id, 
    i.to_id, 
    f.full_name as fromFullName, 
    f.status as fromStatus, 
    f.image as fromImage, 
    t.full_name as toFullName, 
    t.status as toStatus, 
    t.image as toImage, 
    i.last_message, 
    i.last_message_time, 
    i.last_message_type 
FROM coach_invitations as i 
LEFT JOIN users as f ON (f.id = i.from_id) 
LEFT JOIN users as t ON (t.id = i.to_id) 
WHERE 
    f.status = 1 
    AND t.status = 1 
    AND i.last_message_from IS NOT NULL 
    AND (
        (from_id = '` + user_id + `' AND i.status = 2) 
        OR (to_id = '` + user_id + `' AND i.status = 2)
    ) 
ORDER BY i.updated_at DESC
`;

      }else {
        sql =
         "SELECT i.status as inviteStatus, i.invitation_time as invitation_time, " +
        "(SELECT COUNT(*) FROM messages WHERE messages.invitation_id = i.id AND block_id = '' AND read_status = 0 AND other_user_id = '" + user_id + "') AS totalUnread, " +
        "i.read_status, i.deleted_id, i.last_message_from, i.last_message_to, i.id, i.from_id as from_id, i.to_id, " +
        "f.full_name as fromFullName, f.status as fromStatus, f.image as fromImage, " +
        "t.full_name as toFullName, t.status as toStatus, t.image as toImage, " +
        "i.last_message, i.last_message_time, i.last_message_type, " +
        "CASE " +
        "  WHEN EXISTS ( " +
        "    SELECT 1 FROM user_feedbacks uf " +
        "    WHERE uf.invitation_id = i.id AND (uf.from_id = '" + user_id + "')" +
        "  ) THEN 1 ELSE 0 " +
        "END AS isFeedbackDone, " +
        "CASE " +
        "  WHEN EXISTS ( " +
        "    SELECT 1 FROM userMobile_requests umr " +
        "    WHERE umr.invitation_id = i.id AND (umr.from_id = '" + user_id+ "')" +
        "  ) THEN 1 ELSE 0 " +
        "END AS isMobileRequestDone " +
        "FROM invitations as i " +
        "LEFT JOIN users as f ON (f.id = i.from_id) " +
        "LEFT JOIN users as t ON (t.id = i.to_id) " +
        "WHERE f.status = 1 AND t.status = 1 AND i.last_message_from IS NOT NULL AND " +
        "((from_id = '" + user_id + "' AND i.status = 2) OR (to_id = '" + user_id + "' AND i.status = 2)) " +
        "ORDER BY i.updated_at DESC";
      
      }
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
     // console.log('invitation List=============>',results)
      
      let invitationCountSql =
        `SELECT COUNT(*) AS total
FROM (
    SELECT MAX(i.id) AS latest_id
    FROM invitations AS i
    LEFT JOIN users AS f ON f.id = i.from_id
    LEFT JOIN users AS t ON t.id = i.to_id
    WHERE f.status = 1
      AND t.status = 1
      AND (i.to_id = '${user_id}' OR i.from_id = '${user_id}')
      AND i.status = '0'
    GROUP BY 
      CASE 
          WHEN i.from_id = '${user_id}' THEN i.to_id
          ELSE i.from_id
      END
) AS grouped_invitations`;
      await writeLog(invitationCountSql);

      let invitationCount = await sequelize.query(invitationCountSql, {
        type: QueryTypes.SELECT,
      });

      //console.log(invitationCount); return false;
      //let chatCount		=	 await sequelize.query("SELECT count(*) as total from invitations where (last_message_to ='"+ user_id +"') and status = 2 and read_status=0 and Not FIND_IN_SET('"+ user_id +"', deleted_id) ");

      let chatCountSql =
        "SELECT count(*) as total from invitations as i left join users as f on (f.id=i.from_id) left join users as t on(t.id =i.to_id) where f.status=1 and t.status =1 and (last_message_to ='" +
        user_id +
        "') and i.status = 2 and i.read_status=0";
      await writeLog(chatCountSql);
      let chatCount = await sequelize.query(chatCountSql, {
        type: QueryTypes.SELECT,
      });

         let chatCoachCountSql =
        "SELECT count(*) as total from coach_invitations as i left join users as f on (f.id=i.from_id) left join users as t on(t.id =i.to_id) where f.status=1 and t.status =1 and (last_message_to ='" +
        user_id +
        "') and i.status = 2 and i.read_status=0";
      await writeLog(chatCoachCountSql);
      let chatCoachCount = await sequelize.query(chatCoachCountSql, {
        type: QueryTypes.SELECT,
      });


      let reArrangeResult = [];
      if (results.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "from_id",
          "to_id"
        );
      }
      return {
        status: true,
        message: `success`,
        data: {
          list: reArrangeResult,
          invitationCount: invitationCount[0]["total"],
          chatCount: chatCount[0]["total"],
          chatCoachCount: chatCoachCount[0]["total"],
        },
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },

  rescheduleDate: async (req) => {
    try {
      let data = req?.data;
      const user_id = req?.id;
      let invitationId = data?.invitationId;
      let invitationTime = data?.invitation_time;
      let type = data?.type;

      
const today = new Date();
const subscriptionQuery = `
  SELECT * FROM user_subscriptions 
  WHERE user_id = :userId 
  ORDER BY id DESC 
  LIMIT 1
`;

const subscription = await sequelize.query(subscriptionQuery, {
  type: QueryTypes.SELECT,
  replacements: { userId: user_id }
});

const currentSubscription = subscription[0]; 
// 2. Get the subscription plan
let subscriptionPlan = null;
if (currentSubscription) {
  const planQuery = `SELECT * FROM subscription_plans WHERE id = :planId LIMIT 1`;
  const planResult = await sequelize.query(planQuery, {
    type: QueryTypes.SELECT,
    replacements: { planId: currentSubscription.plan_id }
  });
  subscriptionPlan = planResult[0];
}

// 3. Determine the start date
let startDate = today;
if (currentSubscription) {
  const expiryDate = new Date(currentSubscription.expiry);
  startDate = expiryDate < today ? expiryDate : today;
}

// 4. Count invitations
// const invitationCountQuery = `
//   SELECT COUNT(*) as count FROM invitations 
//   WHERE (
//     from_id = :userId1 OR to_id = :userId2
//   ) 
//   AND invited_by IS NULL
//   AND status = 0
// `;

// const invitationResult = await sequelize.query(invitationCountQuery, {
//   type: QueryTypes.SELECT,
//   replacements: {
//     userId1: user_id,
//     userId2: user_id
//   }
// });

const invitationCountQuery = `
  SELECT COUNT(*) AS count FROM (
    SELECT DISTINCT 
      LEAST(from_id, to_id) AS user1, 
      GREATEST(from_id, to_id) AS user2
    FROM invitations
    WHERE (
      from_id = :userId OR to_id = :userId
    )
    AND invited_by IS NOT NULL
    AND status = 2
  ) AS unique_invitations;
`;

const invitationResult = await sequelize.query(invitationCountQuery, {
  type: QueryTypes.SELECT,
  replacements: {
    userId: user_id
  }
});

const invitationCount = parseInt(invitationResult[0]?.count || 0);
if (invitationCount && invitationCount >= (subscriptionPlan?.reschedule_date || 0)) {
console.log('harendra====>',`In this subscription plan you can re schedule date up to ${subscriptionPlan.reschedule_date}. Subscribe to Premium Plan just now for unlimited access.`);
  return {
    status: false,
    message: `In this subscription plan you can re schedule date up to ${subscriptionPlan.reschedule_date}. Subscribe to Premium Plan just now for unlimited access.`,
    data: { action: "inviteSent", inviteStatus: 4 },
  };

}

      sql =
        "select * from `invitations` WHERE `invitations`.`id` = '" +
        invitationId +
        "'; ";
      await writeLog(sql);
      const resultInvite = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });

      if(user_id==resultInvite[0].from_id){
        from_id=  resultInvite[0].from_id;
        to_id=  resultInvite[0].to_id;     
      }else{
        from_id=  resultInvite[0].to_id;
        to_id=  resultInvite[0].from_id;
      }

      
      let sqlUpdateInvitation =
      "UPDATE `invitations` SET `status` = 0, `invitation_time` = '" +
      invitationTime +
      "', `from_id` = '" +
      from_id +
      "', `to_id` = '" +
      to_id +
      "', `invited_by` = '" +
      user_id +
      "', `updated_at` = CURRENT_TIMESTAMP WHERE `invitations`.`id` = '" +
      invitationId +
      "';";
    
    
    await writeLog(sqlUpdateInvitation);
    
    await sequelize.query(sqlUpdateInvitation);     
                    

        

      // code start to handle sendNotifications

      sql =
        "SELECT i.id,i.status,i.from_id,i.to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `invitations` i left join users receiver on (receiver.id=i.to_id) left join users sender on (sender.id=i.from_id) WHERE i.id = " +
        invitationId +
        " ;";
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(results, "from_id", "to_id");
      }

      const actionType  = 'has sent a reschedule date invitation';

        const title = `${reArrangeResult[0].senderFullName || "User"} ${actionType}`;
        const body = `${reArrangeResult[0].senderFullName || "User"} ${actionType || "Action Needed"} - Please take action!`;

        constType='rescheduleDate';
        const sqlInsertMessage =
          "INSERT INTO `user_notifications` (`user_id`, `description`, `type`, `title`, `created_at`,`link_id`) VALUES ( '" +
          to_id +
          "','" +
          body +
          "', '" +
          constType +
          "', '" +
          title +
          "',  CURRENT_TIMESTAMP,'" +
          from_id +
          "');";
        await writeLog(sqlInsertMessage);
        await sequelize.query(sqlInsertMessage);
      return {
        status: true,
        message: `success`,
        data: {
          from_id: from_id,
          to_id: to_id,
        },
        messages: reArrangeResult,
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },

  rescheduleList: async (req) => {
    try {
      const user_id = req?.id;
      const type = req?.data?.type;
      let sql = "";
      if (type == "Invitation") {
        if (req?.data?.latitude == "" || req?.data?.latitude == undefined) {
          req.data.latitude = 0;
        }
        if (req?.data?.longitude == "" || req?.data?.longitude == undefined) {
          req.data.longitude = 0;
        }
        let haversine =
          "(6371 * acos(cos(radians(" +
          req?.data?.latitude +
          ")) * cos(radians(f.latitude))* cos(radians(f.longitude)- radians(" +
          req?.data?.longitude +
          "))  + sin(radians(" +
          req?.data?.latitude +
          "))* sin(radians(f.latitude))))";

          sql =`SELECT 
    i.status AS inviteStatus,
    i.invitation_time AS invitation_time,
    f.is_verified,
    ${haversine} AS Km,
    TIMESTAMPDIFF(YEAR, f.dob, CURDATE()) AS age,
    na.name AS nationalityWithInterest,
    i.read_status,
    i.last_message_from,
    i.last_message_to,
    i.invited_by,
    i.id,
    i.from_id,
    i.to_id,

    -- From user (sender) details
    f.full_name AS fromFullName,
    f.status AS fromStatus,
    f.image AS fromImage,

    -- To user (receiver) details
    t.full_name AS toFullName,
    t.status AS toStatus,
    t.image AS toImage,

    -- Other user's name/image depending on who is login user (optional if needed separately)
    CASE 
        WHEN i.from_id = '${user_id}' THEN t.full_name
        ELSE f.full_name
    END AS otherFullName,

    CASE 
        WHEN i.from_id = '${user_id}' THEN t.image
        ELSE f.image
    END AS otherImage,

    i.last_message,
    i.last_message_time,
    i.last_message_type
FROM invitations AS i
LEFT JOIN users AS f ON f.id = i.from_id
LEFT JOIN users AS t ON t.id = i.to_id
LEFT JOIN nationalities AS na ON na.id = f.nationality_with_interest
WHERE f.status = 1
  AND t.status = 1
  AND (i.to_id = '${user_id}' OR i.from_id = '${user_id}')
  AND i.status = '2'
  AND i.last_message_from IS NULL 
  AND i.id IN (
      SELECT MAX(inner_i.id)
      FROM invitations AS inner_i
      WHERE (inner_i.to_id = '${user_id}' OR inner_i.from_id = '${user_id}')
        AND inner_i.status = '2'
      GROUP BY 
        CASE 
            WHEN inner_i.from_id = '${user_id}' THEN inner_i.to_id
            ELSE inner_i.from_id
        END
  )
ORDER BY i.last_message_time DESC;
`;

      } else {
        sql =
          "SELECT i.status as inviteStatus,i.invitation_time as invitation_time,(select count(*) from messages where messages.invitation_id = i.id and block_id ='' and read_status=0 and (other_user_id ='" +
          user_id +
          "') ) as totalUnread, i.read_status,i.deleted_id,i.last_message_from,i.last_message_to,i.id,i.from_id as from_id,i.to_id,f.full_name as fromFullName,f.status as fromStatus,f.image as fromImage,t.full_name as toFullName,t.status as toStatus,t.image as toImage,i.last_message,i.last_message_time,i.last_message_type from invitations as i left join users as f on (f.id=i.last_message_from) left join users as t on(t.id =i.last_message_to) where f.status=1 and t.status =1 and ((from_id ='" +
          user_id +
          "')  or (to_id ='" +
          user_id +
          "' and i.status=2))  order by i.updated_at desc";
      }
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      //console.log('result=============>',results)
      let invitationCountSql =
        `SELECT COUNT(*) AS total
FROM (
    SELECT MAX(i.id) AS latest_id
    FROM invitations AS i
    LEFT JOIN users AS f ON f.id = i.from_id
    LEFT JOIN users AS t ON t.id = i.to_id
    WHERE f.status = 1
      AND t.status = 1
      AND (i.to_id = '${user_id}' OR i.from_id = '${user_id}')
      AND i.status = '2'
      AND i.last_message_from IS NULL
    GROUP BY 
      CASE 
          WHEN i.from_id = '${user_id}' THEN i.to_id
          ELSE i.from_id
      END
) AS grouped_invitations`;
      await writeLog(invitationCountSql);

      let invitationCount = await sequelize.query(invitationCountSql, {
        type: QueryTypes.SELECT,
      });

      //console.log(invitationCount); return false;
      //let chatCount		=	 await sequelize.query("SELECT count(*) as total from invitations where (last_message_to ='"+ user_id +"') and status = 2 and read_status=0 and Not FIND_IN_SET('"+ user_id +"', deleted_id) ");

      let chatCountSql =
        "SELECT count(*) as total from invitations as i left join users as f on (f.id=i.from_id) left join users as t on(t.id =i.to_id) where f.status=1 and t.status =1 and (last_message_to ='" +
        user_id +
        "') and i.status = 2 and i.read_status=0";
      await writeLog(chatCountSql);
      let chatCount = await sequelize.query(chatCountSql, {
        type: QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      if (results.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "from_id",
          "to_id"
        );
      }
      return {
        status: true,
        message: `success`,
        data: {
          list: reArrangeResult,
          invitationCount: invitationCount[0]["total"],
          chatCount: chatCount[0]["total"],
        },
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.message, data: {} };
    }
  },



  invitationListnew: async (req) => {
  try {
    const user_id = req?.id;

    let sql = `
      SELECT 
        u.phone_number,
        u.is_verified,
        u.photo_verified,
        u.id,
        u.gender,
        u.points,
        u.full_name,
        u.about_me,
        u.dob,
        u.email,
        u.country,
        u.height_type,
        u.height,
        u.interested_in,
        u.body_types,
        u.partner,
        u.drinking,
        u.looking_for,
        u.interests_id,
        u.lifestyle_choices,
        u.address,
        u.user_education,
        u.user_study,
        u.user_occupation,
        u.work_location_country,
        u.work_location_city,
        u.home_town_country,
        u.home_town_city,
        u.relationship_status,
        u.children_status,
        u.ethnicity_status,
        u.user_language,
        TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) AS age,
        CASE 
          WHEN inv.id IS NULL THEN 0
          ELSE inv.status
        END AS invitation_status
      FROM (
        SELECT user_id_2 AS mutual_id, updated_at
        FROM mutual
        WHERE user_id_1 = :userId

        UNION ALL

        SELECT user_id_1 AS mutual_id, updated_at
        FROM mutual
        WHERE user_id_2 = :userId
      ) AS m
      JOIN users u ON u.id = m.mutual_id
      LEFT JOIN (
        SELECT latest.*
        FROM invitations latest
        INNER JOIN (
          SELECT 
            LEAST(from_id, to_id) AS user_a,
            GREATEST(from_id, to_id) AS user_b,
            MAX(updated_at) AS max_updated
          FROM invitations
          WHERE from_id = :userId OR to_id = :userId
          GROUP BY user_a, user_b
        ) grouped ON 
          LEAST(latest.from_id, latest.to_id) = grouped.user_a AND
          GREATEST(latest.from_id, latest.to_id) = grouped.user_b AND
          latest.updated_at = grouped.max_updated
      ) AS inv ON (
        (inv.to_id = m.mutual_id AND inv.from_id = :userId)
        OR (inv.from_id = m.mutual_id AND inv.to_id = :userId)
      )
      WHERE u.status = 1 
        AND u.role_id = 1 
        AND u.is_profile_completed = 6 
        AND u.id != :userId
      ORDER BY m.updated_at DESC
    `;

    const mutualUsers = await sequelize.query(sql, {
      replacements: { userId: user_id },
      type: QueryTypes.SELECT,
    });

    return {
      status: true,
      message: `success`,
      data: mutualUsers,
    };
  } catch (error) {
    console.log(error);
    return { status: false, message: error?.message, data: {} };
  }
},

  
  
  
  chatConnect: async (req) => {
    try {
      const user_id = req?.id;
      const sql =
        "UPDATE `users` SET `is_online` = '1' WHERE `users`.`id` = " +
        user_id +
        ";";
      await writeLog(sql);
      await sequelize.query(sql);
      return { status: true, message: `success`, data: {} };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },
  chatDisconnect: async (req) => {
    try {
      const user_id = req?.id;
      const sql =
        "UPDATE `users` SET `is_online` = '0' WHERE `users`.`id` = " +
        user_id +
        ";";
      await writeLog(sql);
      await sequelize.query(sql);
      return { status: true, message: `success`, data: {} };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },
  getInbox: async (req) => {
    try {
      const sql =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,sender.full_name as senderFullName FROM `messages` m left join users receiver on (receiver.id=m.user_id) left join users sender on (sender.id=m.other_user_id) WHERE invitation_id = " +
        req?.invitationId +
        " and Not FIND_IN_SET('" +
        req?.user_id +
        "', deleted_id) AND block_id !='" +
        req?.user_id +
        "' order by m.id asc;";
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      }
      return {
        status: true,
        message: "All Messages here.",
        data: reArrangeResult,
        from_id: 0,
        to_id: 0,
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },

    getInboxCoach: async (req) => {
    try {
      const sql =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,sender.full_name as senderFullName FROM `coach_messages` m left join users receiver on (receiver.id=m.user_id) left join users sender on (sender.id=m.other_user_id) WHERE invitation_id = " +
        req?.invitationId +
        " and Not FIND_IN_SET('" +
        req?.user_id +
        "', deleted_id) AND block_id !='" +
        req?.user_id +
        "' order by m.id asc;";
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      }
       console.log(reArrangeResult);
      return {
        status: true,
        message: "All messages here.",
        data: reArrangeResult,
        from_id: 0,
        to_id: 0,
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },

  getInboxVibe: async (req) => {
    try {
      const sql =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,sender.full_name as senderFullName FROM `vibe_messages` m left join users receiver on (receiver.id=m.user_id) left join users sender on (sender.id=m.other_user_id) WHERE invitation_id = " +
        req?.invitationId +
        " and Not FIND_IN_SET('" +
        req?.user_id +
        "', deleted_id) AND block_id !='" +
        req?.user_id +
        "' order by m.id asc;";
      await writeLog(sql);
      const results = await sequelize.query(sql, { type: QueryTypes.SELECT });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      }
      return {
        status: true,
        message: "All messages here.",
        data: reArrangeResult,
        from_id: 0,
        to_id: 0,
      };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },
  deleteChat: async (req) => {
    try {
      const userId = req?.userId;
      const invitationId = req?.invitationId;

      // first remove userId from set
      let sql =
        "UPDATE invitations SET deleted_id = TRIM(BOTH ',' FROM REPLACE(deleted_id, '," +
        userId +
        "', '')) WHERE id = '" +
        invitationId +
        "' and FIND_IN_SET('" +
        userId +
        "', deleted_id) > 0; ";
      await writeLog(sql);
      await sequelize.query(sql);

      // then add userId in set
      sql =
        "UPDATE invitations SET deleted_id = TRIM(BOTH ',' FROM CONCAT(deleted_id, '," +
        userId +
        "')) WHERE id = '" +
        invitationId +
        "' AND FIND_IN_SET('" +
        userId +
        "', deleted_id) = 0; ";
      await writeLog(sql);
      await sequelize.query(sql);

      // first remove userId from set
      sql =
        "UPDATE messages SET deleted_id = TRIM(BOTH ',' FROM REPLACE(deleted_id, '," +
        userId +
        "', '')) WHERE invitation_id = '" +
        invitationId +
        "' and FIND_IN_SET('" +
        userId +
        "', deleted_id) > 0; ";
      await writeLog(sql);
      await sequelize.query(sql);

      // then add userId in set
      sql =
        "UPDATE messages SET deleted_id = TRIM(BOTH ',' FROM CONCAT(deleted_id, '," +
        userId +
        "')) WHERE invitation_id = '" +
        invitationId +
        "' AND FIND_IN_SET('" +
        userId +
        "', deleted_id) = 0; ";
      await writeLog(sql);
      await sequelize.query(sql);

      return { status: true, message: "Chat deleted.", data: {} };
    } catch (error) {
      console.log(error);
      return { status: false, message: error?.massage, data: {} };
    }
  },

  deleteCoachChat: async (req) => {
      try {
        const userId = req?.userId;
        const invitationId = req?.invitationId;
  
        // first remove userId from set
        let sql =
          "UPDATE coach_invitations SET deleted_id = TRIM(BOTH ',' FROM REPLACE(deleted_id, '," +
          userId +
          "', '')) WHERE id = '" +
          invitationId +
          "' and FIND_IN_SET('" +
          userId +
          "', deleted_id) > 0; ";
        await writeLog(sql);
        await sequelize.query(sql);
  
        // then add userId in set
        sql =
          "UPDATE coach_invitations SET deleted_id = TRIM(BOTH ',' FROM CONCAT(deleted_id, '," +
          userId +
          "')) WHERE id = '" +
          invitationId +
          "' AND FIND_IN_SET('" +
          userId +
          "', deleted_id) = 0; ";
        await writeLog(sql);
        await sequelize.query(sql);
  
        // first remove userId from set
        sql =
          "UPDATE coach_messages SET deleted_id = TRIM(BOTH ',' FROM REPLACE(deleted_id, '," +
          userId +
          "', '')) WHERE invitation_id = '" +
          invitationId +
          "' and FIND_IN_SET('" +
          userId +
          "', deleted_id) > 0; ";
        await writeLog(sql);
        await sequelize.query(sql);
  
        // then add userId in set
        sql =
          "UPDATE coach_messages SET deleted_id = TRIM(BOTH ',' FROM CONCAT(deleted_id, '," +
          userId +
          "')) WHERE invitation_id = '" +
          invitationId +
          "' AND FIND_IN_SET('" +
          userId +
          "', deleted_id) = 0; ";
        await writeLog(sql);
        await sequelize.query(sql);
  
        return { status: true, message: "Chat deleted.", data: {} };
      } catch (error) {
        console.log(error);
        return { status: false, message: error?.massage, data: {} };
      }
    },
  sendMessage: async (data, type) => {
    try {
      let checkInactiveUser =
        "SELECT status FROM users WHERE id = '" + data?.otherUserId + "'";
      await writeLog(checkInactiveUser);
      let checkInactiveUserResult = await sequelize.query(checkInactiveUser, {
        type: QueryTypes.SELECT,
      });

      if (
        checkInactiveUserResult.length > 0 &&
        checkInactiveUserResult[0].status != 1
      ) {
        data?.callback?.({
          status: 2,
          message:
            "Sorry, the user you are trying to message is currently inactive.",
          data: {},
        });
        return;
      }

      const sql =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.userId +
        " AND block_user_id = '" +
        data?.otherUserId +
        "'";
      await writeLog(sql);
      let blockResultBlock = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });
      if (blockResultBlock.length > 0) {
        data?.callback?.({
          status: 0,
          message: "You blocked this contact.",
          data: {},
        });
        return;
      }

      const sqlCheckBlock =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.otherUserId +
        " AND block_user_id = '" +
        data?.userId +
        "'";
      let blockResult = await sequelize.query(sqlCheckBlock, {
        type: QueryTypes.SELECT,
      });
      let block_id = "";
      let read_status = 0;
      if (blockResult?.length > 0) {
        block_id = data?.otherUserId;
        read_status = 1;
      }

      const sqlInsertMessage =
        "INSERT INTO `messages` (`user_id`, `invitation_id`, `type`, `message`, `created_at`,`other_user_id`,`block_id`) VALUES ( '" +
        data?.userId +
        "','" +
        data?.invitationId +
        "', '" +
        type +
        "', '" +
        data?.message +
        "',  CURRENT_TIMESTAMP,'" +
        data?.otherUserId +
        "','" +
        block_id +
        "');";
      await writeLog(sqlInsertMessage);
      await sequelize.query(sqlInsertMessage);

      const sqlUpdateInvitation =
        "UPDATE `invitations` SET deleted_id =  '' ,read_status=" +
        read_status +
        ",`last_message` = '" +
        data?.message +
        "', `last_message_time` = CURRENT_TIMESTAMP, `last_message_type` = '" +
        type +
        "', `last_message_from` = '" +
        data?.userId +
        "', `last_message_to` = '" +
        data?.otherUserId +
        "', `updated_at` = CURRENT_TIMESTAMP WHERE `invitations`.`id` = '" +
        data?.invitationId +
        "';";

      await writeLog(sqlInsertMessage);

      await sequelize.query(sqlUpdateInvitation);

      const sqlSelect =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,receiver.notification_status as receiverNotificationSatus,sender.notification_status as senderNotificationSatus,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `messages` m left join users receiver on (receiver.id=m.other_user_id) left join users sender on (sender.id=m.user_id) WHERE invitation_id = " +
        data?.invitationId +
        " order by m.id desc limit 1;";
      await writeLog(sqlSelect);
      const results = await sequelize.query(sqlSelect, {
        type: QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      } 
      const response = { 
        status: 1,
        message: `success`,
        data: {
          from_id: data?.userId,
          to_id: data?.otherUserId,
          block_id: block_id,
        },
        messages: reArrangeResult,
      };
      const sockets = data?.sockets;
	 
      if (response?.status) {
        if (
          sockets[response?.data?.from_id] &&
          response?.data?.from_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.from_id]) {
            sockets[response?.data?.from_id][index].emit(
              "getLatestData",
              response
            );
            sockets[response?.data?.from_id][index].emit(
              "getSendMessageResponse",
              response?.messages
            );
          }
        }
        if (
          sockets[response?.data?.to_id] &&
          response?.data?.to_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.to_id]) {
            sockets[response?.data?.to_id][index].emit(
              "getLatestData",
              response
            );
            sockets[response?.data?.to_id][index].emit(
              "getSendMessageResponse",
              response?.messages
            );
          }
        }
      }
      data?.callback?.(response);
	   //console.log(response);
      if (
        (response?.status === true || response?.status === 1) &&
        response?.data?.to_id != response?.data?.block_id && response?.messages[0]?.receiverNotificationSatus
      ) {
		  //console.log(123);
        const title = `${response?.messages[0]?.senderFullName} sent a new message!`;
        const message = data?.message;
        let notificationMessage;
        if (
          response?.messages[0]?.receiverDeviceType == "android" ||
          response?.messages[0]?.receiverDeviceType == "Android"
        ) {
          notificationMessage = [
            {
              data: {
                title: title,
                body: message,
                data: JSON.stringify({
                  type: "CHAT",
                  senderId: response?.messages[0]?.user_id?.toString(),
                  senderName: response?.messages[0]?.senderFullName,
                  senderImage: response?.messages[0]?.toImage,
                  invitationId:
                    response?.messages[0]?.invitation_id?.toString(),
                }),
              },
              token: response?.messages[0]?.receiverDeviceToken,
              android: { ttl: 10, priority: "high" },
            },
          ];
        } else {
          notificationMessage = [
            {
              notification: {
                title: title,
                body: message,
              },
              data: {
                type: "CHAT",
                senderId: response?.messages[0]?.user_id?.toString(),
                senderName: response?.messages[0]?.senderFullName,
                senderImage: response?.messages[0]?.toImage,
                invitationId: response?.messages[0]?.invitation_id?.toString(),
              },
              token: response?.messages[0]?.receiverDeviceToken,
            },
          ];
        }
        if (
          notificationMessage != undefined &&
          notificationMessage[0]["token"] != ""
        ) {
		  console.log(notificationMessage);
          sendNotification(notificationMessage);
        }
      }
    } catch (error) {
      console.log(error);
    }
  },

  
  sendCoachMessage: async (data, type) => {
      if (typeof data == 'string') {
			 data = JSON.parse(data);
		}

    console.log('==========>',data,data?.otherUserId)
    try {
      let checkInactiveUser =
        "SELECT status FROM users WHERE id = '" + data?.otherUserId + "'";
      await writeLog(checkInactiveUser);
      let checkInactiveUserResult = await sequelize.query(checkInactiveUser, {
        type: QueryTypes.SELECT,
      });

      if (
        checkInactiveUserResult.length > 0 &&
        checkInactiveUserResult[0].status != 1
      ) {
        data?.callback?.({
          status: 2,
          message:
            "Sorry, the user you are trying to message is currently inactive.",
          data: {},
        });
        return;
      }

      const sql =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.userId +
        " AND block_user_id = '" +
        data?.otherUserId +
        "'";
      await writeLog(sql);
      let blockResultBlock = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });
      if (blockResultBlock.length > 0) {
        data?.callback?.({
          status: 0,
          message: "You blocked this contact.",
          data: {},
        });
        return;
      }

      const sqlCheckBlock =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.otherUserId +
        " AND block_user_id = '" +
        data?.userId +
        "'";
      let blockResult = await sequelize.query(sqlCheckBlock, {
        type: QueryTypes.SELECT,
      });
      let block_id = "";
      let read_status = 0;
      if (blockResult?.length > 0) {
        block_id = data?.otherUserId;
        read_status = 1;
      }

      const sqlInsertMessage =
        "INSERT INTO `coach_messages` (`user_id`, `invitation_id`, `type`, `message`, `created_at`,`other_user_id`,`block_id`) VALUES ( '" +
        data?.userId +
        "','" +
        data?.invitationId +
        "', '" +
        type +
        "', '" +
        data?.message +
        "',  CURRENT_TIMESTAMP,'" +
        data?.otherUserId +
        "','" +
        block_id +
        "');";
      await writeLog(sqlInsertMessage);
      await sequelize.query(sqlInsertMessage);

      const sqlUpdateInvitation =
        "UPDATE `coach_invitations` SET deleted_id =  '' ,read_status=" +
        read_status +
        ",`last_message` = '" +
        data?.message +
        "', `last_message_time` = CURRENT_TIMESTAMP, `last_message_type` = '" +
        type +
        "', `last_message_from` = '" +
        data?.userId +
        "', `last_message_to` = '" +
        data?.otherUserId +
        "', `updated_at` = CURRENT_TIMESTAMP WHERE `coach_invitations`.`id` = '" +
        data?.invitationId +
        "';";

      await writeLog(sqlInsertMessage);

      await sequelize.query(sqlUpdateInvitation);

      const sqlSelect =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,receiver.notification_status as receiverNotificationSatus,sender.notification_status as senderNotificationSatus,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `coach_messages` m left join users receiver on (receiver.id=m.other_user_id) left join users sender on (sender.id=m.user_id) WHERE invitation_id = " +
        data?.invitationId +
        " order by m.id desc limit 1;";
      await writeLog(sqlSelect);
      const results = await sequelize.query(sqlSelect, {
        type: QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      } 
      const response = { 
        status: 1,
        message: `success`,
        data: {
          from_id: data?.userId,
          to_id: data?.otherUserId,
          block_id: block_id,
        },
        messages: reArrangeResult,
      };
      const sockets = data?.sockets;
	 
      if (response?.status) {
        if (
          sockets[response?.data?.from_id] &&
          response?.data?.from_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.from_id]) {
            sockets[response?.data?.from_id][index].emit(
              "getLatestCoachData",
              response
            );
            sockets[response?.data?.from_id][index].emit(
              "getSendCoachMessageResponse",
              response?.messages
            );
          }
        }
        if (
          sockets[response?.data?.to_id] &&
          response?.data?.to_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.to_id]) {
            sockets[response?.data?.to_id][index].emit(
              "getLatestCoachData",
              response
            );
            sockets[response?.data?.to_id][index].emit(
              "getSendCoachMessageResponse",
              response?.messages
            );
          }
        }
      }
      data?.callback?.(response);
	   //console.log(response);
      if (
        (response?.status === true || response?.status === 1) &&
        response?.data?.to_id != response?.data?.block_id && response?.messages[0]?.receiverNotificationSatus
      ) {
		  //console.log(123);
        const title = `${response?.messages[0]?.senderFullName} sent a new message!`;
        const message = data?.message;
        let notificationMessage;
        if (
          response?.messages[0]?.receiverDeviceType == "android" ||
          response?.messages[0]?.receiverDeviceType == "Android"
        ) {
          notificationMessage = [
            {
              data: {
                title: title,
                body: message,
                data: JSON.stringify({
                  type: "CHATCOACH",
                  senderId: response?.messages[0]?.user_id?.toString(),
                  senderName: response?.messages[0]?.senderFullName,
                  senderImage: response?.messages[0]?.toImage,
                  invitationId:
                    response?.messages[0]?.invitation_id?.toString(),
                }),
              },
              token: response?.messages[0]?.receiverDeviceToken,
              android: { ttl: 10, priority: "high" },
            },
          ];
        } else {
          notificationMessage = [
            {
              notification: {
                title: title,
                body: message,
              },
              data: {
                type: "CHATCOACH",
                senderId: response?.messages[0]?.user_id?.toString(),
                senderName: response?.messages[0]?.senderFullName,
                senderImage: response?.messages[0]?.toImage,
                invitationId: response?.messages[0]?.invitation_id?.toString(),
              },
              token: response?.messages[0]?.receiverDeviceToken,
            },
          ];
        }
        if (
          notificationMessage != undefined &&
          notificationMessage[0]["token"] != ""
        ) {
		  console.log(notificationMessage);
          sendNotification(notificationMessage);
        }
      }
    } catch (error) {
      console.log(error);
    }
  },


sendVibeMessage: async (data, type) => {
    try {
      let checkInactiveUser =
        "SELECT status FROM users WHERE id = '" + data?.otherUserId + "'";
      await writeLog(checkInactiveUser);
      let checkInactiveUserResult = await sequelize.query(checkInactiveUser, {
        type: QueryTypes.SELECT,
      });

      if (
        checkInactiveUserResult.length > 0 &&
        checkInactiveUserResult[0].status != 1
      ) {
        data?.callback?.({
          status: 2,
          message:
            "Sorry, the user you are trying to message is currently inactive.",
          data: {},
        });
        return;
      }

      const sql =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.userId +
        " AND block_user_id = '" +
        data?.otherUserId +
        "'";
      await writeLog(sql);
      let blockResultBlock = await sequelize.query(sql, {
        type: QueryTypes.SELECT,
      });
      if (blockResultBlock.length > 0) {
        data?.callback?.({
          status: 0,
          message: "You blocked this contact.",
          data: {},
        });
        return;
      }

      const sqlCheckBlock =
        "SELECT * FROM user_blocks WHERE user_id = " +
        data?.otherUserId +
        " AND block_user_id = '" +
        data?.userId +
        "'";
      let blockResult = await sequelize.query(sqlCheckBlock, {
        type: QueryTypes.SELECT,
      });
      let block_id = "";
      let read_status = 0;
      if (blockResult?.length > 0) {
        block_id = data?.otherUserId;
        read_status = 1;
      }

      const sqlInsertMessage =
        "INSERT INTO `vibe_messages` (`user_id`, `invitation_id`, `type`, `message`, `created_at`,`other_user_id`,`block_id`) VALUES ( '" +
        data?.userId +
        "','" +
        data?.invitationId +
        "', '" +
        type +
        "', '" +
        data?.message +
        "',  CURRENT_TIMESTAMP,'" +
        data?.otherUserId +
        "','" +
        block_id +
        "');";
      await writeLog(sqlInsertMessage);
      await sequelize.query(sqlInsertMessage);
      const sqlUpdateInvitation =
        "UPDATE `invitations` SET deleted_id =  '' ,read_status=" +
        read_status +
        ",`last_message_time` = CURRENT_TIMESTAMP, `last_message_type` = '" +
        type +
        "', `last_message_from` = '" +
        data?.userId +
        "', `last_message_to` = '" +
        data?.otherUserId +
        "', `updated_at` = CURRENT_TIMESTAMP WHERE `invitations`.`id` = '" +
        data?.invitationId +
        "';";

      await writeLog(sqlInsertMessage);

     // await sequelize.query(sqlUpdateInvitation);
console.log(sqlInsertMessage);
      const sqlSelect =
        "SELECT m.*,m.message as last_message,m.user_id as from_id,m.other_user_id as to_id,receiver.full_name as receiverFullName,receiver.device_type as receiverDeviceType,receiver.notification_status as receiverNotificationSatus,sender.notification_status as senderNotificationSatus,sender.device_type as senderDeviceType,receiver.device_token as receiverDeviceToken,sender.device_token as senderDeviceToken,sender.full_name as senderFullName FROM `vibe_messages` m left join users receiver on (receiver.id=m.other_user_id) left join users sender on (sender.id=m.user_id) WHERE invitation_id = " +
        data?.invitationId +
        " order by m.id desc limit 1;";
      await writeLog(sqlSelect);
      const results = await sequelize.query(sqlSelect, {
        type: QueryTypes.SELECT,
      });
      let reArrangeResult = [];
      if (results?.length > 0) {
        reArrangeResult = await combineProfilePic(
          results,
          "other_user_id",
          "user_id"
        );
      } 
      const response = { 
        status: 1,
        message: `success`,
        data: {
          from_id: data?.userId,
          to_id: data?.otherUserId,
          block_id: block_id,
        },
        vibe_messages: reArrangeResult,
      };
      const sockets = data?.sockets;
	 
      if (response?.status) {
        if (
          sockets[response?.data?.from_id] &&
          response?.data?.from_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.from_id]) {
            sockets[response?.data?.from_id][index].emit(
              "getLatestDataVibe",
              response
            );
            sockets[response?.data?.from_id][index].emit(
              "getSendMessageVibeResponse",
              response?.vibe_messages
            );
          }
        }
        if (
          sockets[response?.data?.to_id] &&
          response?.data?.to_id != response?.data?.block_id
        ) {
          for (let index in sockets[response?.data?.to_id]) {
            sockets[response?.data?.to_id][index].emit(
              "getLatestDataVibe",
              response
            );
            sockets[response?.data?.to_id][index].emit(
              "getSendMessageVibeResponse",
              response?.vibe_messages
            );
          }
        }
      }
      data?.callback?.(response);
	   //console.log(response);
      if (
        (response?.status === true || response?.status === 1) &&
        response?.data?.to_id != response?.data?.block_id && response?.vibe_messages[0]?.receiverNotificationSatus
      ) {
		  //console.log(123);
        const title = `${response?.vibe_messages[0]?.senderFullName} sent a new message!`;
        const message = data?.message;
        let notificationMessage;
        if (
          response?.vibe_messages[0]?.receiverDeviceType == "android" ||
          response?.vibe_messages[0]?.receiverDeviceType == "Android"
        ) {
          notificationMessage = [
            {
              data: {
                title: title,
                body: message,
                data: JSON.stringify({
                  type: "CHATVIBE",
                  senderId: response?.vibe_messages[0]?.user_id?.toString(),
                  senderName: response?.vibe_messages[0]?.senderFullName,
                  senderImage: response?.vibe_messages[0]?.toImage,
                  invitationId:
                    response?.vibe_messages[0]?.invitation_id?.toString(),
                }),
              },
              token: response?.vibe_messages[0]?.receiverDeviceToken,
              android: { ttl: 10, priority: "high" },
            },
          ];
        } else {
          notificationMessage = [
            {
              notification: {
                title: title,
                body: message,
              },
              data: {
                type: "CHATVIBE",
                senderId: response?.vibe_messages[0]?.user_id?.toString(),
                senderName: response?.vibe_messages[0]?.senderFullName,
                senderImage: response?.vibe_messages[0]?.toImage,
                invitationId: response?.vibe_messages[0]?.invitation_id?.toString(),
              },
              token: response?.vibe_messages[0]?.receiverDeviceToken,
            },
          ];
        }
        if (
          notificationMessage != undefined &&
          notificationMessage[0]["token"] != ""
        ) {
		  console.log(notificationMessage);
          sendNotification(notificationMessage);
        }
      }
    } catch (error) {
      console.log(error);
    }
  },
};
async function combineProfilePic(
  results = [],
  fromField = null,
  
  toField = null
) {
  const reArrangeResult = [];
  const userIds = [];
  const reArrangePhotos = {};
  results.forEach((resultRow) => {
   
    userIds.push(resultRow[fromField]);
    userIds.push(resultRow[toField]);
  });


  const sqlPhotos =
    "SELECT user_id,thumb from user_photos where user_id in (" +
    userIds +
    ") and is_primary=1";
  await writeLog(sqlPhotos);
  const resultsPhotos = await sequelize.query(sqlPhotos, {
    type: QueryTypes.SELECT,
  });

  resultsPhotos.forEach((reArrangeRow) => {
    reArrangePhotos[reArrangeRow?.user_id + "_key"] = reArrangeRow?.thumb;
  });
  results.forEach((reArrangeRow) => {
    reArrangeRow.Km = reArrangeRow?.Km * 0.621371;
    let receiverThumb = "";
    let senderThumb = "";
    if (
      typeof reArrangePhotos[reArrangeRow[toField] + "_key"] !== "undefined"
    ) {
      receiverThumb = reArrangePhotos[reArrangeRow[toField] + "_key"];
    }
    if (
      typeof reArrangePhotos[reArrangeRow[fromField] + "_key"] !== "undefined"
    ) {
      senderThumb = reArrangePhotos[reArrangeRow[fromField] + "_key"];
    }
    if (receiverThumb != "") {
      receiverThumb =
        process.env.SERVER_URL +
        "/uploads/users/" +
        reArrangeRow[toField] +
        "/" +
        receiverThumb;
    } else {
      receiverThumb = process.env.SERVER_URL + "/images/no-image.png";
    }
    if (senderThumb != "") {
      senderThumb =
        process.env.SERVER_URL +
        "/uploads/users/" +
        reArrangeRow[fromField] +
        "/" +
        senderThumb;
    } else {
      senderThumb = process.env.SERVER_URL + "/images/no-image.png";
    }
    reArrangeResult.push({
      ...reArrangeRow,
      toImage: receiverThumb,
      fromImage: senderThumb,
    });
  });
  return reArrangeResult;
}
